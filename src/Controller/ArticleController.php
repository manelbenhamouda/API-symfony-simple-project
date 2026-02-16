<?php

namespace App\Controller;

use App\Dto\ArticleCreateDto;
use App\Dto\ArticleUpdateDto;
use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\User;
use App\Repository\ArticleRepository;
use App\Repository\CategorieRepository;
use App\Security\ArticleVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/articles')]
class ArticleController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'api_articles_list', methods: ['GET'])]
    public function list(ArticleRepository $repo): JsonResponse
    {
        $articles = $repo->findBy(['status' => 'published']);

        $data = array_map(fn(Article $a) => [
            'id' => $a->getId(),
            'titre' => $a->getTitre(),
            'content' => $a->getContent(),
            'created_at' => $a->getCreatedAt()->format('c'),
            'author' => $a->getUser()->getEmail(),
            'categorie' => $a->getCategorie()->getName(),
        ], $articles);

        return $this->json($data);
    }

    #[Route('', name: 'api_articles_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] ArticleCreateDto $dto,
        CategorieRepository $catRepo
    ): JsonResponse {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $categorie = $catRepo->find($dto->categorieId);
        if (!$categorie) {
            return $this->json(['message' => 'Category not found'], Response::HTTP_NOT_FOUND);
        }

        $article = new Article();
        $article->setTitre($dto->titre);
        $article->setContent($dto->content);
        $article->setCategorie($categorie);
        $article->setUser($user);
        // Status is 'draft' by default via constructor/property

        $this->em->persist($article);
        $this->em->flush();

        return $this->json([
            'id' => $article->getId(),
            'status' => $article->getStatus()
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_articles_show', methods: ['GET'])]
    public function show(Article $article): JsonResponse
    {
        if ($article->getStatus() !== 'published' && $this->getUser() !== $article->getUser()) {
            // Or allow admin to see drafts. For now strict: public only sees published.
            // If user is connected checking ownership to see draft is nice but prompt says "Lecture : Tout est public (Articles ayant le statut « published »)".
            // So if not published, return 404 or 403.
            // Let's assume ONLY published are visible publicly.
            return $this->json(['message' => 'Not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'id' => $article->getId(),
            'titre' => $article->getTitre(),
            'content' => $article->getContent(),
            'status' => $article->getStatus(),
            'created_at' => $article->getCreatedAt()->format('c'),
            'author' => $article->getUser()->getEmail(),
            'categorie' => [
                'id' => $article->getCategorie()->getId(),
                'name' => $article->getCategorie()->getName(),
            ],
            'categorieId' => $article->getCategorie()->getId(), // Helper for frontend
        ]);
    }

    #[Route('/{id}', name: 'api_articles_update', methods: ['PUT'])]
    #[IsGranted(ArticleVoter::EDIT, subject: 'article')]
    public function update(
        Article $article,
        #[MapRequestPayload] ArticleUpdateDto $dto,
        CategorieRepository $catRepo
    ): JsonResponse {
        $categorie = $catRepo->find($dto->categorieId);
        if (!$categorie) {
            return $this->json(['message' => 'Category not found'], Response::HTTP_NOT_FOUND);
        }

        $article->setTitre($dto->titre);
        $article->setContent($dto->content);
        $article->setCategorie($categorie);
        // Status is preserved.

        $this->em->flush();

        return $this->json(['message' => 'Article updated']);
    }

    #[Route('/{id}', name: 'api_articles_delete', methods: ['DELETE'])]
    #[IsGranted(ArticleVoter::EDIT, subject: 'article')]
    public function delete(Article $article, \App\Repository\CommentaireRepository $commentRepo): JsonResponse
    {
        // Manually delete comments to avoid Foreign Key constraint violation
        // (Since we didn't configured onDelete="CASCADE" in DB/Entity)
        $comments = $commentRepo->findBy(['article' => $article]);
        foreach ($comments as $comment) {
            $this->em->remove($comment);
        }

        $this->em->remove($article);
        $this->em->flush();

        return $this->json(['message' => 'Article deleted']);
    }

    #[Route('/{id}/status', name: 'api_articles_status', methods: ['PATCH'])]
    #[IsGranted(ArticleVoter::ADMIN_STATUS, subject: 'article')]
    public function updateStatus(Article $article, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $newStatus = $data['status'] ?? null;

        if (!in_array($newStatus, ['draft', 'published'])) {
            return $this->json(['message' => 'Invalid status'], Response::HTTP_BAD_REQUEST);
        }

        $article->setStatus($newStatus);
        $this->em->flush();

        return $this->json(['status' => $article->getStatus()]);
    }
}

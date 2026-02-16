<?php

namespace App\Controller;

use App\Dto\CommentaireDto;
use App\Entity\Article;
use App\Entity\Commentaire;
use App\Entity\User;
use App\Repository\CommentaireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/articles/{id}/comments')]
class CommentaireController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'api_comments_list', methods: ['GET'])]
    public function list(Article $article): JsonResponse
    {
        // Publicly visible
        // $comments = $article->getCommentaires() ?? [];
        // Since I didn't add OneToMany in Article explicitly in my previous step (I only added ManyToOne in Commentaire),
        // I should better use Repository to fetch comments for the article.

        // Let's use the repository instead of the relation if it's not defined.
        // Actually, let's inject Repository.
        return $this->listFromRepo($article, $this->em->getRepository(Commentaire::class));
    }

    private function listFromRepo(Article $article, CommentaireRepository $repo): JsonResponse
    {
        $comments = $repo->findBy(['article' => $article], ['created_at' => 'DESC']);

        $data = array_map(fn(Commentaire $c) => [
            'id' => $c->getId(),
            'content' => $c->getContent(),
            'created_at' => $c->getCreatedAt()->format('c'),
            'author' => $c->getUser()?->getEmail() ?? 'Unknown',
        ], $comments);

        return $this->json($data);
    }

    #[Route('', name: 'api_comments_create', methods: ['POST'])]
    public function create(
        Article $article,
        #[MapRequestPayload] CommentaireDto $dto
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $commentaire = new Commentaire();
        $commentaire->setContent($dto->content);
        $commentaire->setArticle($article);
        $commentaire->setUser($user);

        $this->em->persist($commentaire);
        $this->em->flush();

        return $this->json([
            'id' => $commentaire->getId(),
            'content' => $commentaire->getContent()
        ], Response::HTTP_CREATED);
    }
}

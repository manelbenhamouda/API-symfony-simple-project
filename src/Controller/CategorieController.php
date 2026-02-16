<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Repository\CategorieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/categories')]
class CategorieController extends AbstractController
{
    #[Route('', name: 'api_categories_list', methods: ['GET'])]
    public function list(CategorieRepository $repo): JsonResponse
    {
        $categories = $repo->findAll();

        $data = array_map(fn(Categorie $c) => [
            'id' => $c->getId(),
            'name' => $c->getName(),
        ], $categories);

        return $this->json($data);
    }
}

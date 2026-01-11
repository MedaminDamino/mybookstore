<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\PublisherRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CatalogController extends AbstractController
{
    #[Route('/categories', name: 'category_index')]
    public function categories(CategoryRepository $categoryRepository): Response
    {
        return $this->render('catalog/categories.html.twig', [
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/publishers', name: 'publisher_index')]
    public function publishers(PublisherRepository $publisherRepository): Response
    {
        return $this->render('catalog/publishers.html.twig', [
            'publishers' => $publisherRepository->findBy([], ['name' => 'ASC']),
        ]);
    }
}

<?php

namespace App\Controller;

use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\PublisherRepository;
use App\Repository\AuthorRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(
        CategoryRepository $categoryRepository,
        BookRepository $bookRepository,
        PublisherRepository $publisherRepository,
        AuthorRepository $authorRepository,
    ): Response {
        $featuredBooks = $bookRepository->findBy([], ['createdAt' => 'DESC'], 8);
        $categories = $categoryRepository->findBy([], ['name' => 'ASC'], 6);
        
        // Get stats
        $totalBooks = $bookRepository->count([]);
        $totalCategories = $categoryRepository->count([]);
        $totalAuthors = $authorRepository->count([]);
        
        // Get top publishers (by book count)
        $topPublishers = $publisherRepository->createQueryBuilder('p')
            ->select('p, COUNT(b.id) as bookCount')
            ->leftJoin('p.books', 'b')
            ->groupBy('p.id')
            ->orderBy('bookCount', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        return $this->render('home/index.html.twig', [
            'featuredBooks' => $featuredBooks,
            'categories' => $categories,
            'topPublishers' => $topPublishers,
            'stats' => [
                'books' => $totalBooks,
                'categories' => $totalCategories,
                'authors' => $totalAuthors,
            ],
        ]);
    }
}

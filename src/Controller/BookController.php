<?php

namespace App\Controller;

use App\Entity\Book;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use App\Repository\CategoryRepository;
use App\Repository\PublisherRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BookController extends AbstractController
{
    #[Route('/books', name: 'book_index')]
    public function index(
        Request $request,
        BookRepository $bookRepository,
        CategoryRepository $categoryRepository,
        PublisherRepository $publisherRepository,
        AuthorRepository $authorRepository,
        PaginatorInterface $paginator,
    ): Response {
        $filters = [
            'category' => $request->query->get('category'),
            'publisher' => $request->query->get('publisher'),
            'author' => $request->query->get('author'),
            'keyword' => $request->query->get('keyword'),
            'minPrice' => $request->query->get('minPrice'),
            'maxPrice' => $request->query->get('maxPrice'),
        ];

        $sortBy = $request->query->get('sort', 'createdAt');
        $sortOrder = $request->query->get('order', 'DESC');

        $queryBuilder = $bookRepository->createSearchQueryBuilder($filters, $sortBy, $sortOrder);

        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            12 // Items per page
        );

        return $this->render('book/index.html.twig', [
            'pagination' => $pagination,
            'filters' => $filters,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'publishers' => $publisherRepository->findBy([], ['name' => 'ASC']),
            'authors' => $authorRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/books/{slug}', name: 'book_show', requirements: ['slug' => '[a-z0-9-]+'])]
    public function show(BookRepository $bookRepository, EntityManagerInterface $entityManager, string $slug): Response
    {
        $book = $bookRepository->findBySlug($slug);

        // Fallback to ID if slug not found (for backward compatibility)
        if (!$book && is_numeric($slug)) {
            $book = $bookRepository->find((int) $slug);
        }

        if (!$book) {
            throw $this->createNotFoundException('Book not found.');
        }

        // Generate slug if missing
        if (!$book->getSlug()) {
            $slugger = new \Symfony\Component\String\Slugger\AsciiSlugger();
            $newSlug = $slugger->slug($book->getTitle())->lower()->toString();
            // Ensure uniqueness
            $baseSlug = $newSlug;
            $counter = 1;
            while ($bookRepository->findOneBy(['slug' => $newSlug])) {
                $newSlug = $baseSlug.'-'.$counter;
                $counter++;
            }
            $book->setSlug($newSlug);
            $entityManager->persist($book);
            $entityManager->flush();
        }

        return $this->render('book/show.html.twig', [
            'book' => $book,
        ]);
    }
}

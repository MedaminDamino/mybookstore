<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    public function search(array $filters): array
    {
        $queryBuilder = $this->createQueryBuilder('book')
            ->distinct()
            ->leftJoin('book.authors', 'author')
            ->addSelect('author')
            ->leftJoin('book.publisher', 'publisher')
            ->addSelect('publisher')
            ->leftJoin('book.category', 'category')
            ->addSelect('category');

        if (!empty($filters['category'])) {
            $queryBuilder
                ->andWhere('category.id = :category')
                ->setParameter('category', $filters['category']);
        }

        if (!empty($filters['publisher'])) {
            $queryBuilder
                ->andWhere('publisher.id = :publisher')
                ->setParameter('publisher', $filters['publisher']);
        }

        if (!empty($filters['author'])) {
            $queryBuilder
                ->andWhere('author.id = :author')
                ->setParameter('author', $filters['author']);
        }

        if (!empty($filters['keyword'])) {
            $queryBuilder
                ->andWhere('book.title LIKE :keyword OR book.description LIKE :keyword')
                ->setParameter('keyword', '%'.$filters['keyword'].'%');
        }

        if (null !== $filters['minPrice'] && '' !== $filters['minPrice']) {
            $queryBuilder
                ->andWhere('book.price >= :minPrice')
                ->setParameter('minPrice', $filters['minPrice']);
        }

        if (null !== $filters['maxPrice'] && '' !== $filters['maxPrice']) {
            $queryBuilder
                ->andWhere('book.price <= :maxPrice')
                ->setParameter('maxPrice', $filters['maxPrice']);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findBySlug(string $slug): ?Book
    {
        return $this->createQueryBuilder('book')
            ->leftJoin('book.authors', 'author')
            ->addSelect('author')
            ->leftJoin('book.publisher', 'publisher')
            ->addSelect('publisher')
            ->leftJoin('book.category', 'category')
            ->addSelect('category')
            ->where('book.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function createSearchQueryBuilder(array $filters, ?string $sortBy = null, ?string $sortOrder = 'ASC')
    {
        $queryBuilder = $this->createQueryBuilder('book')
            ->distinct()
            ->leftJoin('book.authors', 'author')
            ->addSelect('author')
            ->leftJoin('book.publisher', 'publisher')
            ->addSelect('publisher')
            ->leftJoin('book.category', 'category')
            ->addSelect('category');

        if (!empty($filters['category'])) {
            $queryBuilder
                ->andWhere('category.id = :category')
                ->setParameter('category', $filters['category']);
        }

        if (!empty($filters['publisher'])) {
            $queryBuilder
                ->andWhere('publisher.id = :publisher')
                ->setParameter('publisher', $filters['publisher']);
        }

        if (!empty($filters['author'])) {
            $queryBuilder
                ->andWhere('author.id = :author')
                ->setParameter('author', $filters['author']);
        }

        if (!empty($filters['keyword'])) {
            $queryBuilder
                ->andWhere('book.title LIKE :keyword OR book.description LIKE :keyword OR author.name LIKE :keyword')
                ->setParameter('keyword', '%'.$filters['keyword'].'%');
        }

        if (null !== $filters['minPrice'] && '' !== $filters['minPrice']) {
            $queryBuilder
                ->andWhere('book.price >= :minPrice')
                ->setParameter('minPrice', $filters['minPrice']);
        }

        if (null !== $filters['maxPrice'] && '' !== $filters['maxPrice']) {
            $queryBuilder
                ->andWhere('book.price <= :maxPrice')
                ->setParameter('maxPrice', $filters['maxPrice']);
        }

        // Sorting
        if ($sortBy) {
            $allowedSorts = ['title', 'price', 'createdAt'];
            if (in_array($sortBy, $allowedSorts, true)) {
                $queryBuilder->orderBy('book.'.$sortBy, $sortOrder);
            }
        } else {
            $queryBuilder->orderBy('book.createdAt', 'DESC');
        }

        return $queryBuilder;
    }
}

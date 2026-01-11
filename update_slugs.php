<?php

require __DIR__.'/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

(new Dotenv())->bootEnv(__DIR__.'/.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();

$container = $kernel->getContainer();
$entityManager = $container->get('doctrine.orm.entity_manager');
$bookRepository = $entityManager->getRepository(\App\Entity\Book::class);

$books = $bookRepository->findAll();
$slugger = new \Symfony\Component\String\Slugger\AsciiSlugger();

$updated = 0;
foreach ($books as $book) {
    if (null === $book->getSlug() || '' === $book->getSlug()) {
        $slug = $slugger->slug($book->getTitle())->lower()->toString();
        // Ensure uniqueness
        $baseSlug = $slug;
        $counter = 1;
        while ($bookRepository->findOneBy(['slug' => $slug])) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }
        $book->setSlug($slug);
        $entityManager->persist($book);
        $updated++;
    }
}

$entityManager->flush();

echo "Updated $updated book slugs.\n";


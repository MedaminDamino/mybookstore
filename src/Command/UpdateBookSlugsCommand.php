<?php

namespace App\Command;

use App\Entity\Book;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

#[AsCommand(
    name: 'app:update-book-slugs',
    description: 'Update slugs for all books that don\'t have one',
)]
class UpdateBookSlugsCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $slugger = new AsciiSlugger();
        $bookRepository = $this->entityManager->getRepository(Book::class);
        $books = $bookRepository->findAll();

        $updated = 0;
        foreach ($books as $book) {
            if (null === $book->getSlug() || '' === $book->getSlug()) {
                $slug = $slugger->slug($book->getTitle())->lower()->toString();
                $book->setSlug($slug);
                $this->entityManager->persist($book);
                $updated++;
            }
        }

        $this->entityManager->flush();

        $output->writeln(sprintf('Updated %d book slugs.', $updated));

        return Command::SUCCESS;
    }
}


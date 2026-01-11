<?php

namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:load-demo-data',
    description: 'Load demo data into the database (reloads fixtures).',
)]
class LoadDemoDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('purge', 'p', InputOption::VALUE_NONE, 'Purge database before loading fixtures')
            ->setHelp(
                <<<'HELP'
The <info>%command.name%</info> command loads demo data into the database using Doctrine fixtures.

<info>php %command.full_name%</info>

This will create:
  - 15-25 Categories
  - 12-20 Publishers
  - 40-80 Authors
  - 300-600 Books
  - 3 default users (admin, agent, user)

To purge existing data before loading:
  <info>php %command.full_name% --purge</info>

Test accounts created:
  - admin@mybookstore.tn / Password123! (ROLE_ADMIN)
  - agent@mybookstore.tn / Password123! (ROLE_AGENT)
  - user@mybookstore.tn / Password123! (ROLE_ABONNE)
HELP
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Loading Demo Data');

        if ($input->getOption('purge')) {
            $io->warning('This will purge all existing data!');
            if (!$io->confirm('Are you sure you want to continue?', false)) {
                $io->info('Operation cancelled.');

                return Command::SUCCESS;
            }
        }

        $io->info('Loading fixtures...');
        $io->note('This may take a few moments depending on the amount of data.');

        // Execute fixtures load command
        $command = $this->getApplication()->find('doctrine:fixtures:load');
        $fixturesInput = new \Symfony\Component\Console\Input\ArrayInput([
            'command' => 'doctrine:fixtures:load',
            '--no-interaction' => true,
            '--purge-with-truncate' => $input->getOption('purge'),
        ]);
        $fixturesInput->setInteractive(false);
        $returnCode = $command->run($fixturesInput, $output);

        if (Command::SUCCESS === $returnCode) {
            $io->success('Demo data loaded successfully!');

            $io->section('Test Accounts');
            $io->table(
                ['Email', 'Password', 'Role'],
                [
                    ['admin@mybookstore.tn', 'Password123!', 'ROLE_ADMIN'],
                    ['agent@mybookstore.tn', 'Password123!', 'ROLE_AGENT'],
                    ['user@mybookstore.tn', 'Password123!', 'ROLE_ABONNE'],
                ]
            );

            $io->section('Data Summary');
            $bookCount = $this->entityManager->getRepository(\App\Entity\Book::class)->count([]);
            $categoryCount = $this->entityManager->getRepository(\App\Entity\Category::class)->count([]);
            $authorCount = $this->entityManager->getRepository(\App\Entity\Author::class)->count([]);
            $publisherCount = $this->entityManager->getRepository(\App\Entity\Publisher::class)->count([]);

            $io->table(
                ['Entity', 'Count'],
                [
                    ['Books', number_format($bookCount)],
                    ['Categories', number_format($categoryCount)],
                    ['Authors', number_format($authorCount)],
                    ['Publishers', number_format($publisherCount)],
                ]
            );

            return Command::SUCCESS;
        }

        $io->error('Failed to load demo data.');

        return Command::FAILURE;
    }
}


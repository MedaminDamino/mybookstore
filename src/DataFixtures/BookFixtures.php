<?php

namespace App\DataFixtures;

use App\Entity\Book;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\String\Slugger\AsciiSlugger;

class BookFixtures extends Fixture implements DependentFixtureInterface
{
    private AsciiSlugger $slugger;
    private array $usedSlugs = [];
    private array $usedIsbns = [];

    public function __construct()
    {
        $this->slugger = new AsciiSlugger();
    }

    public function getDependencies(): array
    {
        return [
            CategoryFixtures::class,
            PublisherFixtures::class,
            AuthorFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');
        $filesystem = new Filesystem();
        $projectDir = dirname(__DIR__, 2);
        $coverDir = $projectDir.'/public/uploads/covers';
        $filesystem->mkdir($coverDir);

        // Create default cover image if it doesn't exist
        $defaultCoverPath = $coverDir.'/default.jpg';
        if (!$filesystem->exists($defaultCoverPath)) {
            $this->createDefaultCover($defaultCoverPath, $filesystem);
        }

        // Get all entities from database (dependencies are already loaded)
        $categories = $manager->getRepository(\App\Entity\Category::class)->findAll();
        $publishers = $manager->getRepository(\App\Entity\Publisher::class)->findAll();
        $authors = $manager->getRepository(\App\Entity\Author::class)->findAll();

        // Ensure we have at least some data
        if (empty($categories) || empty($publishers) || empty($authors)) {
            throw new \RuntimeException('Categories, Publishers, or Authors fixtures must be loaded before Books.');
        }

        // Create 300-600 books
        $bookCount = max(300, $faker->numberBetween(300, 600));

        // Ensure we have at least 8 books for featured section
        if ($bookCount < 8) {
            $bookCount = 8;
        }

        for ($i = 0; $i < $bookCount; ++$i) {
            $book = new Book();

            // Generate realistic title (2-5 words)
            $title = $faker->sentence($faker->numberBetween(2, 5));
            $title = rtrim($title, '.');
            $book->setTitle($title);

            // Generate unique slug
            $slug = $this->generateUniqueSlug($title, $manager);
            $book->setSlug($slug);

            // Generate unique ISBN
            $isbn = $this->generateUniqueIsbn($faker);
            $book->setIsbn($isbn);

            // Realistic price range (5.99 to 89.99)
            $book->setPrice((string) $faker->randomFloat(2, 5.99, 89.99));

            // Stock (0-100, but ensure some books are in stock)
            $stock = $i < ($bookCount * 0.9) ? $faker->numberBetween(1, 100) : $faker->numberBetween(0, 5);
            $book->setStock($stock);

            // Description (3-5 paragraphs)
            $book->setDescription($faker->paragraph($faker->numberBetween(3, 5)));

            // Assign category
            $book->setCategory($faker->randomElement($categories));

            // Assign publisher
            $book->setPublisher($faker->randomElement($publishers));

            // Add 1-3 authors
            $authorCount = $faker->numberBetween(1, min(3, count($authors)));
            $bookAuthors = $faker->randomElements($authors, $authorCount);
            foreach ($bookAuthors as $author) {
                $book->addAuthor($author);
            }

            // Set cover image name (will use default.jpg)
            $book->setCoverImageName('default.jpg');

            // Note: createdAt and updatedAt are set automatically by lifecycle callbacks
            $manager->persist($book);

            // Flush every 50 books to ensure proper timestamp distribution
            if (0 === ($i + 1) % 50) {
                $manager->flush();
                // Small delay to ensure different timestamps
                usleep(1000);
            }
        }

        $manager->flush();
    }

    private function generateUniqueSlug(string $text, ObjectManager $manager): string
    {
        $baseSlug = $this->slugger->slug($text)->lower()->toString();
        $slug = $baseSlug;
        $counter = 1;

        // Check both in-memory array and database for uniqueness
        while (in_array($slug, $this->usedSlugs, true) || $this->slugExistsInDatabase($slug, $manager)) {
            $slug = $baseSlug.'-'.$counter;
            ++$counter;
        }

        $this->usedSlugs[] = $slug;

        return $slug;
    }

    private function slugExistsInDatabase(string $slug, ObjectManager $manager): bool
    {
        $existing = $manager->getRepository(\App\Entity\Book::class)->findOneBy(['slug' => $slug]);

        return null !== $existing;
    }

    private function generateUniqueIsbn(\Faker\Generator $faker): string
    {
        $isbn = $faker->isbn13();

        while (in_array($isbn, $this->usedIsbns, true)) {
            $isbn = $faker->isbn13();
        }

        $this->usedIsbns[] = $isbn;

        return $isbn;
    }

    private function createDefaultCover(string $path, Filesystem $filesystem): void
    {
        // Create a simple placeholder image
        // Try to create a JPG using GD if available, otherwise use SVG
        if (function_exists('imagecreatetruecolor')) {
            // Create a simple JPG placeholder
            $width = 400;
            $height = 600;
            $image = imagecreatetruecolor($width, $height);

            // Colors
            $bgColor = imagecolorallocate($image, 240, 240, 240);
            $bookColor = imagecolorallocate($image, 224, 224, 224);
            $borderColor = imagecolorallocate($image, 204, 204, 204);
            $textColor = imagecolorallocate($image, 102, 102, 102);

            // Fill background
            imagefill($image, 0, 0, $bgColor);

            // Draw book rectangle
            imagefilledrectangle($image, 50, 50, 350, 550, $bookColor);
            imagerectangle($image, 50, 50, 350, 550, $borderColor);

            // Add text
            $fontSize = 5; // GD built-in font size
            $text = 'Book Cover';
            $textWidth = imagefontwidth($fontSize) * strlen($text);
            $textX = ($width - $textWidth) / 2;
            $textY = $height / 2 - 20;
            imagestring($image, $fontSize, $textX, $textY, $text, $textColor);

            $text2 = 'Placeholder';
            $textWidth2 = imagefontwidth($fontSize) * strlen($text2);
            $textX2 = ($width - $textWidth2) / 2;
            imagestring($image, $fontSize, $textX2, $textY + 30, $text2, $textColor);

            // Save as JPG
            imagejpeg($image, $path, 85);
            imagedestroy($image);
        } else {
            // Fallback to SVG if GD is not available
            $svgContent = '<?xml version="1.0" encoding="UTF-8"?>
<svg width="400" height="600" xmlns="http://www.w3.org/2000/svg">
  <rect width="400" height="600" fill="#f0f0f0"/>
  <rect x="50" y="50" width="300" height="500" fill="#e0e0e0" stroke="#ccc" stroke-width="2"/>
  <text x="200" y="280" font-family="Arial, sans-serif" font-size="24" fill="#666" text-anchor="middle">Book Cover</text>
  <text x="200" y="320" font-family="Arial, sans-serif" font-size="16" fill="#999" text-anchor="middle">Placeholder</text>
</svg>';
            $filesystem->dumpFile($path, $svgContent);
        }
    }
}

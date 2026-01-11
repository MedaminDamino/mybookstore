<?php

namespace App\DataFixtures;

use App\Entity\Category;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\String\Slugger\AsciiSlugger;

class CategoryFixtures extends Fixture
{
    private AsciiSlugger $slugger;
    private array $usedSlugs = [];

    public function __construct()
    {
        $this->slugger = new AsciiSlugger();
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');

        // Realistic bookstore categories
        $categoryNames = [
            'Fiction',
            'Science Fiction',
            'Fantasy',
            'Romance',
            'Thriller',
            'Mystery',
            'Biography',
            'History',
            'Philosophy',
            'Psychology',
            'Programming',
            'Web Development',
            'AI & Data Science',
            'Business',
            'Self Improvement',
            'Non-Fiction',
            'Science',
            'Cooking',
            'Travel',
            'Art',
            'Children\'s Books',
            'Young Adult',
            'Poetry',
            'Drama',
            'Horror',
            'Adventure',
            'Education',
            'Reference',
            'Health & Fitness',
            'Religion & Spirituality',
        ];

        $categoryCount = $faker->numberBetween(15, 25);
        $selectedCategories = $faker->randomElements($categoryNames, $categoryCount);

        foreach ($selectedCategories as $index => $name) {
            $category = new Category();
            $category->setName($name);
            $slug = $this->generateUniqueSlug($name);
            $category->setSlug($slug);
            $manager->persist($category);
            $this->addReference('category_'.$slug, $category);
        }

        $manager->flush();
    }

    private function generateUniqueSlug(string $text): string
    {
        $baseSlug = $this->slugger->slug($text)->lower()->toString();
        $slug = $baseSlug;
        $counter = 1;

        while (in_array($slug, $this->usedSlugs, true)) {
            $slug = $baseSlug.'-'.$counter;
            ++$counter;
        }

        $this->usedSlugs[] = $slug;

        return $slug;
    }
}

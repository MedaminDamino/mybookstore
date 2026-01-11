<?php

namespace App\DataFixtures;

use App\Entity\Author;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AuthorFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');

        // Create 40-80 authors with realistic names
        $authorCount = $faker->numberBetween(40, 80);

        for ($i = 0; $i < $authorCount; ++$i) {
            $author = new Author();
            $author->setName($faker->name());
            $author->setBio($faker->paragraph(2));
            $manager->persist($author);
            $this->addReference('author_'.$i, $author);
        }

        $manager->flush();
    }
}

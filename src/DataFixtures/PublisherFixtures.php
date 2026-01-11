<?php

namespace App\DataFixtures;

use App\Entity\Publisher;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class PublisherFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');

        // Realistic publishers
        $publisherNames = [
            'O\'Reilly Media',
            'Penguin Random House',
            'HarperCollins',
            'Packt Publishing',
            'Wiley',
            'Springer',
            'Pearson',
            'Hachette',
            'Simon & Schuster',
            'Macmillan',
            'McGraw-Hill',
            'Oxford University Press',
            'Cambridge University Press',
            'Manning Publications',
            'No Starch Press',
            'Addison-Wesley',
            'MIT Press',
            'Princeton University Press',
            'Harvard University Press',
            'Stanford University Press',
        ];

        $publisherCount = $faker->numberBetween(12, 20);
        $selectedPublishers = $faker->randomElements($publisherNames, $publisherCount);

        foreach ($selectedPublishers as $name) {
            $publisher = new Publisher();
            $publisher->setName($name);
            $publisher->setDescription($faker->paragraph(3));
            $manager->persist($publisher);
            $this->addReference('publisher_'.$name, $publisher);
        }

        $manager->flush();
    }
}

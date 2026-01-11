<?php

namespace App\DataFixtures;

use App\Entity\Address;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AddressFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');

        // Get all users from database
        $users = $manager->getRepository(\App\Entity\User::class)->findAll();

        if (empty($users)) {
            throw new \RuntimeException('User fixtures must be loaded before Address fixtures.');
        }

        // Add addresses for default users
        $admin = $this->findUserByEmail($users, 'admin@mybookstore.tn');
        if ($admin) {
            $this->addAddress($admin, $faker, $manager, 'Office');
        }

        $agent = $this->findUserByEmail($users, 'agent@mybookstore.tn');
        if ($agent) {
            $this->addAddress($agent, $faker, $manager, 'Warehouse');
        }

        $user = $this->findUserByEmail($users, 'user@mybookstore.tn');
        if ($user) {
            $this->addAddress($user, $faker, $manager, 'Home');
        }

        // Add addresses for regular users
        foreach ($users as $user) {
            // Skip if already has address (admin, agent, user)
            if (in_array($user->getEmail(), ['admin@mybookstore.tn', 'agent@mybookstore.tn', 'user@mybookstore.tn'], true)) {
                continue;
            }
            $this->addAddress($user, $faker, $manager, 'Home');
        }

        $manager->flush();
    }

    private function findUserByEmail(array $users, string $email): ?\App\Entity\User
    {
        foreach ($users as $user) {
            if ($user->getEmail() === $email) {
                return $user;
            }
        }

        return null;
    }

    private function addAddress(\App\Entity\User $user, \Faker\Generator $faker, ObjectManager $manager, string $label): void
    {
        $address = new Address();
        $address->setUser($user);
        $address->setLabel($label);
        $address->setFullName($user->getFirstName().' '.$user->getLastName());
        $address->setPhone($user->getPhone() ?? $faker->phoneNumber());
        $address->setStreet($faker->streetAddress());
        $address->setCity($faker->city());
        $address->setZip($faker->postcode());
        $address->setCountry($faker->country());
        $address->setIsDefault(true);
        $manager->persist($address);
    }
}

<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('en_US');

        // Create default users with known credentials
        $admin = $this->createUser(
            'admin@mybookstore.tn',
            'Password123!',
            ['ROLE_ADMIN'],
            $faker
        );
        $manager->persist($admin);
        $this->addReference('user_admin', $admin);

        $agent = $this->createUser(
            'agent@mybookstore.tn',
            'Password123!',
            ['ROLE_AGENT'],
            $faker
        );
        $manager->persist($agent);
        $this->addReference('user_agent', $agent);

        $user = $this->createUser(
            'user@mybookstore.tn',
            'Password123!',
            ['ROLE_ABONNE'],
            $faker
        );
        $manager->persist($user);
        $this->addReference('user_regular', $user);

        // Create additional regular users (5-10)
        $additionalUserCount = $faker->numberBetween(5, 10);
        for ($i = 0; $i < $additionalUserCount; ++$i) {
            $regularUser = $this->createUser(
                $faker->unique()->email(),
                'Password123!',
                ['ROLE_ABONNE'],
                $faker
            );
            $manager->persist($regularUser);
            $this->addReference('user_regular_'.$i, $regularUser);
        }

        $manager->flush();
    }

    private function createUser(string $email, string $plainPassword, array $roles, \Faker\Generator $faker): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName($faker->firstName());
        $user->setLastName($faker->lastName());
        $user->setPhone($faker->phoneNumber());
        $user->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        return $user;
    }
}

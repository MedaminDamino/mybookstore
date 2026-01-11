<?php

namespace App\Repository;

use App\Entity\Cart;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cart>
 */
class CartRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cart::class);
    }

    public function findActiveForUser(User $user): ?Cart
    {
        return $this->createQueryBuilder('cart')
            ->andWhere('cart.user = :user')
            ->andWhere('cart.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', Cart::STATUS_ACTIVE)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

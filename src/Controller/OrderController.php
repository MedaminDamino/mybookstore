<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ABONNE')]
class OrderController extends AbstractController
{
    #[Route('/orders', name: 'order_index')]
    public function index(OrderRepository $orderRepository): Response
    {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('order/index.html.twig', [
            'orders' => $orderRepository->findBy(['user' => $user], ['createdAt' => 'DESC']),
        ]);
    }
}

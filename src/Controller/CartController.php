<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\User;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ABONNE')]
class CartController extends AbstractController
{
    #[Route('/cart', name: 'cart_index')]
    public function index(CartService $cartService): Response
    {
        $cartItems = $cartService->getCartItemsWithBooks();
        $total = $cartService->getTotal();

        return $this->render('cart/index.html.twig', [
            'cartItems' => $cartItems,
            'total' => $total,
        ]);
    }

    #[Route('/cart/add/{id}', name: 'cart_add', methods: ['POST'])]
    public function add(
        Book $book,
        Request $request,
        CartService $cartService,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (false === $this->isCsrfTokenValid('add_to_cart_'.$book->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('warning', 'Invalid cart token.');

            return $this->redirectToRoute('book_show', ['slug' => $book->getSlug()]);
        }

        if ($book->getStock() < 1) {
            $this->addFlash('warning', 'This book is out of stock.');

            return $this->redirectToRoute('book_show', ['slug' => $book->getSlug()]);
        }

        $quantity = (int) ($request->request->get('quantity', 1));
        if ($quantity < 1) {
            $quantity = 1;
        }

        $cartService->addItem($book, $quantity);
        $this->addFlash('success', 'Book added to cart.');

        return $this->redirectToRoute('cart_index');
    }

    #[Route('/cart/update/{id}', name: 'cart_update', methods: ['POST'])]
    public function update(
        Book $book,
        Request $request,
        CartService $cartService,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (false === $this->isCsrfTokenValid('update_cart_item_'.$book->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('warning', 'Invalid cart token.');

            return $this->redirectToRoute('cart_index');
        }

        $quantity = (int) $request->request->get('quantity', 1);
        if ($quantity < 1) {
            $quantity = 1;
        }

        if ($quantity > $book->getStock()) {
            $this->addFlash('warning', 'Not enough stock available.');
            $quantity = $book->getStock();
        }

        $cartService->updateItem($book->getId(), $quantity);
        $this->addFlash('success', 'Cart updated.');

        return $this->redirectToRoute('cart_index');
    }

    #[Route('/cart/remove/{id}', name: 'cart_remove', methods: ['POST'])]
    public function remove(
        Book $book,
        Request $request,
        CartService $cartService,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (false === $this->isCsrfTokenValid('remove_cart_item_'.$book->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('warning', 'Invalid cart token.');

            return $this->redirectToRoute('cart_index');
        }

        $cartService->removeItem($book->getId());
        $this->addFlash('success', 'Item removed from cart.');

        return $this->redirectToRoute('cart_index');
    }
}

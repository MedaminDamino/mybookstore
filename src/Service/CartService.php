<?php

namespace App\Service;

use App\Entity\Book;
use App\Repository\BookRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private BookRepository $bookRepository,
    ) {
    }

    /**
     * @return array<int, array{book_id: int, quantity: int, unit_price: string}>
     */
    public function getCart(): array
    {
        $session = $this->requestStack->getSession();
        $cart = $session->get(self::SESSION_KEY, []);

        // Validate cart items (remove books that no longer exist)
        $validatedCart = [];
        foreach ($cart as $item) {
            $book = $this->bookRepository->find($item['book_id'] ?? null);
            if ($book && ($item['quantity'] ?? 0) > 0) {
                $validatedCart[] = [
                    'book_id' => $book->getId(),
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'] ?? $book->getPrice(),
                ];
            }
        }

        if (count($validatedCart) !== count($cart)) {
            $session->set(self::SESSION_KEY, $validatedCart);
        }

        return $validatedCart;
    }

    public function addItem(Book $book, int $quantity = 1): void
    {
        $cart = $this->getCart();
        $bookId = $book->getId();

        $found = false;
        foreach ($cart as &$item) {
            if ($item['book_id'] === $bookId) {
                $item['quantity'] += $quantity;
                $item['unit_price'] = $book->getPrice(); // Update price
                $found = true;
                break;
            }
        }

        if (!$found) {
            $cart[] = [
                'book_id' => $bookId,
                'quantity' => $quantity,
                'unit_price' => $book->getPrice(),
            ];
        }

        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function updateItem(int $bookId, int $quantity): bool
    {
        if ($quantity < 1) {
            return $this->removeItem($bookId);
        }

        $cart = $this->getCart();
        $found = false;

        foreach ($cart as &$item) {
            if ($item['book_id'] === $bookId) {
                $item['quantity'] = $quantity;
                $found = true;
                break;
            }
        }

        if ($found) {
            $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
        }

        return $found;
    }

    public function removeItem(int $bookId): bool
    {
        $cart = $this->getCart();
        $originalCount = count($cart);

        $cart = array_filter($cart, static fn (array $item): bool => $item['book_id'] !== $bookId);
        $cart = array_values($cart); // Re-index

        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);

        return count($cart) < $originalCount;
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    public function getItemCount(): int
    {
        $cart = $this->getCart();
        $count = 0;
        foreach ($cart as $item) {
            $count += $item['quantity'];
        }

        return $count;
    }

    public function getTotal(): float
    {
        $cart = $this->getCart();
        $total = 0.0;

        foreach ($cart as $item) {
            $total += (float) $item['unit_price'] * $item['quantity'];
        }

        return $total;
    }

    /**
     * Get cart items with Book entities loaded.
     *
     * @return array<int, array{book: Book, quantity: int, unit_price: string}>
     */
    public function getCartItemsWithBooks(): array
    {
        $cart = $this->getCart();
        $items = [];

        foreach ($cart as $item) {
            $book = $this->bookRepository->find($item['book_id']);
            if ($book) {
                $items[] = [
                    'book' => $book,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ];
            }
        }

        return $items;
    }

    public function isEmpty(): bool
    {
        return 0 === count($this->getCart());
    }
}


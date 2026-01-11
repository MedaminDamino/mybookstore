<?php

namespace App\Controller;

use App\Entity\Address;
use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Form\CheckoutAddressType;
use App\Repository\AddressRepository;
use App\Repository\CartRepository;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ABONNE')]
class CheckoutController extends AbstractController
{
    private const SESSION_ADDRESS_ID = 'checkout_address_id';

    #[Route('/checkout', name: 'checkout_index')]
    public function index(
        Request $request,
        CartRepository $cartRepository,
        AddressRepository $addressRepository,
        EntityManagerInterface $entityManager,
        SessionInterface $session,
        CartService $cartService,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Check session cart first (this is the source of truth)
        if ($cartService->isEmpty()) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('cart_index');
        }

        // Sync session cart to database cart entity
        $cart = $this->syncSessionCartToDatabase($user, $cartService, $cartRepository, $entityManager);
        
        if (null === $cart || 0 === $cart->getItems()->count()) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('cart_index');
        }

        // Get existing addresses for this user (optional: show as cards)
        $existingAddresses = $addressRepository->findForUser($user);

        // Handle "use existing address" action
        $useAddressId = $request->query->getInt('use_address', 0);
        if ($useAddressId > 0) {
            $existingAddress = $addressRepository->find($useAddressId);
            if ($existingAddress && $existingAddress->getUser() === $user) {
                $session->set(self::SESSION_ADDRESS_ID, $existingAddress->getId());

                return $this->redirectToRoute('checkout_review');
            }
            $this->addFlash('error', 'Invalid address selected.');
        }

        // Create new address form
        $address = new Address();
        // Pre-fill with user's name if available
        if ($user->getFirstName() && $user->getLastName()) {
            $address->setFullName($user->getFirstName().' '.$user->getLastName());
        }
        $address->setCountry('TN'); // Default to Tunisia
        $address->setLabel('Home'); // Default label

        $form = $this->createForm(CheckoutAddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set user and save address
            $address->setUser($user);
            // If no label provided, use city name
            if (empty($address->getLabel())) {
                $address->setLabel($address->getCity());
            }
            // If phone is empty, set a placeholder (entity requires non-empty)
            if (empty(trim($address->getPhone()))) {
                $address->setPhone('N/A');
            }

            $entityManager->persist($address);
            $entityManager->flush();

            // Store address ID in session
            $session->set(self::SESSION_ADDRESS_ID, $address->getId());

            $this->addFlash('success', 'Shipping address saved.');

            return $this->redirectToRoute('checkout_review');
        }

        // Calculate cart total
        $total = 0.0;
        foreach ($cart->getItems() as $item) {
            $total += (float) $item->getUnitPrice() * $item->getQuantity();
        }

        return $this->render('checkout/index.html.twig', [
            'cart' => $cart,
            'form' => $form,
            'existingAddresses' => $existingAddresses,
            'total' => $total,
        ]);
    }

    #[Route('/checkout/review', name: 'checkout_review')]
    public function review(
        CartRepository $cartRepository,
        AddressRepository $addressRepository,
        SessionInterface $session,
        CartService $cartService,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Check session cart first
        if ($cartService->isEmpty()) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('cart_index');
        }

        // Sync session cart to database cart entity
        $cart = $this->syncSessionCartToDatabase($user, $cartService, $cartRepository, $entityManager);
        
        if (null === $cart || 0 === $cart->getItems()->count()) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('cart_index');
        }

        // Get address from session
        $addressId = $session->get(self::SESSION_ADDRESS_ID);
        if (null === $addressId) {
            $this->addFlash('warning', 'Please provide a shipping address.');

            return $this->redirectToRoute('checkout_index');
        }

        $address = $addressRepository->find($addressId);
        if (null === $address || $address->getUser() !== $user) {
            // Security: Address doesn't belong to user or doesn't exist
            $session->remove(self::SESSION_ADDRESS_ID);
            $this->addFlash('error', 'Invalid shipping address. Please provide a new address.');

            return $this->redirectToRoute('checkout_index');
        }

        // Calculate totals
        $total = 0.0;
        foreach ($cart->getItems() as $item) {
            $total += (float) $item->getUnitPrice() * $item->getQuantity();
        }

        return $this->render('checkout/review.html.twig', [
            'cart' => $cart,
            'address' => $address,
            'total' => $total,
        ]);
    }

    #[Route('/checkout/complete', name: 'checkout_complete', methods: ['POST'])]
    public function complete(
        Request $request,
        CartRepository $cartRepository,
        AddressRepository $addressRepository,
        EntityManagerInterface $entityManager,
        SessionInterface $session,
        CartService $cartService,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Check session cart first
        if ($cartService->isEmpty()) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('cart_index');
        }

        // Sync session cart to database cart entity
        $cart = $this->syncSessionCartToDatabase($user, $cartService, $cartRepository, $entityManager);
        
        if (null === $cart || 0 === $cart->getItems()->count()) {
            $this->addFlash('warning', 'Your cart is empty.');

            return $this->redirectToRoute('cart_index');
        }

        if (false === $this->isCsrfTokenValid('checkout_confirm', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token. Please try again.');

            return $this->redirectToRoute('checkout_review');
        }

        // Get address from session
        $addressId = $session->get(self::SESSION_ADDRESS_ID);
        if (null === $addressId) {
            $this->addFlash('warning', 'Please provide a shipping address.');

            return $this->redirectToRoute('checkout_index');
        }

        $address = $addressRepository->find($addressId);
        if (null === $address || $address->getUser() !== $user) {
            $session->remove(self::SESSION_ADDRESS_ID);
            throw $this->createAccessDeniedException('Invalid shipping address.');
        }

        // Create order
        $order = new Order();
        $order->setUser($user);
        $order->setStatus(Order::STATUS_CONFIRMED);
        $order->setShippingFullName($address->getFullName());
        $order->setShippingPhone($address->getPhone() ?: '');
        $order->setShippingStreet($address->getStreet());
        $order->setShippingCity($address->getCity());
        $order->setShippingZip($address->getZip());
        $order->setShippingCountry($address->getCountry());

        $total = 0.0;
        foreach ($cart->getItems() as $item) {
            $book = $item->getBook();
            if (null === $book) {
                continue; // Skip invalid items
            }

            // Check stock availability
            if ($book->getStock() < $item->getQuantity()) {
                $this->addFlash('error', sprintf(
                    'Insufficient stock for "%s". Available: %d, Requested: %d',
                    $book->getTitle(),
                    $book->getStock(),
                    $item->getQuantity()
                ));

                return $this->redirectToRoute('checkout_review');
            }

            // Create order item
            $orderItem = new OrderItem();
            $orderItem->setBookTitle($book->getTitle());
            $orderItem->setUnitPrice($item->getUnitPrice());
            $orderItem->setQuantity($item->getQuantity());
            $order->addItem($orderItem);
            $entityManager->persist($orderItem);

            // Update book stock
            $book->setStock($book->getStock() - $item->getQuantity());

            $total += (float) $item->getUnitPrice() * $item->getQuantity();
        }

        $order->setTotal(number_format($total, 2, '.', ''));

        // Complete the cart
        foreach ($cart->getItems() as $item) {
            $entityManager->remove($item);
        }
        $cart->setStatus(Cart::STATUS_COMPLETED);

        // Persist order
        $entityManager->persist($order);
        $entityManager->flush();

        // Clear checkout session and session cart
        $session->remove(self::SESSION_ADDRESS_ID);
        $cartService->clear();

        $this->addFlash('success', 'Your order has been confirmed successfully!');

        return $this->render('checkout/complete.html.twig', [
            'order' => $order,
        ]);
    }

    /**
     * Sync session cart (CartService) to database Cart entity.
     * This allows checkout to work with database Cart entities while cart management uses session.
     */
    private function syncSessionCartToDatabase(
        User $user,
        CartService $cartService,
        CartRepository $cartRepository,
        EntityManagerInterface $entityManager,
    ): ?Cart {
        // Get or create active cart for user
        $cart = $cartRepository->findActiveForUser($user);
        if (null === $cart) {
            $cart = new Cart();
            $cart->setUser($user);
            $cart->setStatus(Cart::STATUS_ACTIVE);
            $entityManager->persist($cart);
        }

        // Get session cart items
        $sessionCartItems = $cartService->getCartItemsWithBooks();

        // Clear existing cart items
        foreach ($cart->getItems() as $item) {
            $entityManager->remove($item);
        }
        $cart->getItems()->clear();

        // Add session cart items to database cart
        foreach ($sessionCartItems as $sessionItem) {
            $book = $sessionItem['book'];
            if (null === $book) {
                continue;
            }

            $cartItem = new CartItem();
            $cartItem->setCart($cart);
            $cartItem->setBook($book);
            $cartItem->setQuantity($sessionItem['quantity']);
            $cartItem->setUnitPrice($sessionItem['unit_price']);
            $cart->addItem($cartItem);
            $entityManager->persist($cartItem);
        }

        $entityManager->flush();

        return $cart;
    }
}

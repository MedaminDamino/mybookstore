<?php

namespace App\Controller;

use App\Entity\Address;
use App\Entity\User;
use App\Form\AddressType;
use App\Form\ChangePasswordType;
use App\Form\ProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ABONNE')]
class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'profile_index')]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $profileForm = $this->createForm(ProfileFormType::class, $user);
        $profileForm->handleRequest($request);

        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        $newAddress = new Address();
        $addressForm = $this->createForm(AddressType::class, $newAddress);
        $addressForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Profile updated.');

            return $this->redirectToRoute('profile_index');
        }

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $newPassword = (string) $passwordForm->get('newPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $entityManager->flush();
            $this->addFlash('success', 'Password updated.');

            return $this->redirectToRoute('profile_index');
        }

        if ($addressForm->isSubmitted() && $addressForm->isValid()) {
            $newAddress->setUser($user);
            if (true === $newAddress->isDefault()) {
                $this->unsetDefaultAddresses($user, $entityManager);
            }
            $entityManager->persist($newAddress);
            $entityManager->flush();
            $this->addFlash('success', 'Address added.');

            return $this->redirectToRoute('profile_index');
        }

        return $this->render('profile/index.html.twig', [
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
            'addressForm' => $addressForm,
            'addresses' => $user->getAddresses(),
        ]);
    }

    #[Route('/profile/address/{id}/edit', name: 'profile_address_edit')]
    public function editAddress(
        Address $address,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User || $address->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(AddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (true === $address->isDefault()) {
                $this->unsetDefaultAddresses($user, $entityManager, $address);
            }
            $entityManager->flush();
            $this->addFlash('success', 'Address updated.');

            return $this->redirectToRoute('profile_index');
        }

        return $this->render('profile/edit_address.html.twig', [
            'addressForm' => $form,
            'address' => $address,
        ]);
    }

    #[Route('/profile/address/{id}/delete', name: 'profile_address_delete', methods: ['POST'])]
    public function deleteAddress(
        Address $address,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getUser();
        if (false === $user instanceof User || $address->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete_address_'.$address->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($address);
            $entityManager->flush();
            $this->addFlash('success', 'Address deleted.');
        }

        return $this->redirectToRoute('profile_index');
    }

    private function unsetDefaultAddresses(User $user, EntityManagerInterface $entityManager, ?Address $exclude = null): void
    {
        foreach ($user->getAddresses() as $existing) {
            if (null !== $exclude && $existing->getId() === $exclude->getId()) {
                continue;
            }
            if (true === $existing->isDefault()) {
                $existing->setIsDefault(false);
                $entityManager->persist($existing);
            }
        }
    }
}

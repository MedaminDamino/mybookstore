<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends AbstractCrudController
{
    private UserPasswordHasherInterface $passwordHasher;
    private MailerInterface $mailer;
    private EntityManagerInterface $entityManager;
    private UrlGeneratorInterface $urlGenerator;

    public function __construct(
        UserPasswordHasherInterface $passwordHasher,
        MailerInterface $mailer,
        EntityManagerInterface $entityManager,
        UrlGeneratorInterface $urlGenerator,
    ) {
        $this->passwordHasher = $passwordHasher;
        $this->mailer = $mailer;
        $this->entityManager = $entityManager;
        $this->urlGenerator = $urlGenerator;
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('User')->setEntityLabelInPlural('Users');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            EmailField::new('email'),
            TextField::new('firstName'),
            TextField::new('lastName'),
            TextField::new('phone')->setRequired(false),
            ChoiceField::new('roles')
                ->allowMultipleChoices()
                ->renderAsBadges()
                ->setChoices([
                    'Abonne' => 'ROLE_ABONNE',
                    'Agent' => 'ROLE_AGENT',
                    'Admin' => 'ROLE_ADMIN',
                ]),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        $resetPassword = Action::new('resetPassword', 'Reset password', 'fa-solid fa-key')
            ->linkToCrudAction('resetPassword');

        return $actions
            ->add(Crud::PAGE_INDEX, $resetPassword)
            ->add(Crud::PAGE_EDIT, $resetPassword);
    }

    public function resetPassword(AdminContext $context): Response
    {
        $entity = $context->getEntity()->getInstance();
        if (false === $entity instanceof User) {
            throw $this->createNotFoundException('User not found.');
        }

        $temporaryPassword = bin2hex(random_bytes(4));
        $entity->setPassword($this->passwordHasher->hashPassword($entity, $temporaryPassword));
        $this->entityManager->flush();

        $email = (new Email())
            ->from('no-reply@mybookstore.local')
            ->to($entity->getEmail())
            ->subject('Your temporary password')
            ->text(sprintf('Hello %s,%sYour temporary password is: %s%sPlease change it after signing in.', $entity->getFirstName(), PHP_EOL.PHP_EOL, $temporaryPassword, PHP_EOL.PHP_EOL));

        try {
            $this->mailer->send($email);
            $this->addFlash('success', 'Temporary password emailed to the user.');
        } catch (TransportExceptionInterface $exception) {
            $this->addFlash('warning', 'Temporary password generated, but email delivery failed.');
        }

        $url = $context->getReferrer() ?? $this->urlGenerator->generate('admin');

        return $this->redirect($url);
    }
}

<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use App\Controller\Admin\AuthorCrudController;
use App\Controller\Admin\BookCrudController;
use App\Controller\Admin\CategoryCrudController;
use App\Controller\Admin\DashboardController;
use App\Controller\Admin\OrderCrudController;
use App\Controller\Admin\PublisherCrudController;
use App\Controller\Admin\UserCrudController;
use App\Controller\BookController;
use App\Controller\CartController;
use App\Controller\CatalogController;
use App\Controller\CheckoutController;
use App\Controller\HomeController;
use App\Controller\LocaleController;
use App\Controller\OrderController;
use App\Controller\ProfileController;
use App\Controller\RegistrationController;
use App\Controller\SecurityController;
use App\Entity\Address;
use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Category;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Publisher;
use App\Entity\User;
use App\Form\AddressType;
use App\Form\ChangePasswordType;
use App\Form\CheckoutAddressType;
use App\Form\ProfileFormType;
use App\Form\RegistrationFormType;
use App\Repository\AddressRepository;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use App\Repository\CartItemRepository;
use App\Repository\CartRepository;
use App\Repository\CategoryRepository;
use App\Repository\OrderItemRepository;
use App\Repository\OrderRepository;
use App\Repository\PublisherRepository;
use App\Repository\UserRepository;
use App\Command\LoadDemoDataCommand;
use App\EventSubscriber\LocaleSubscriber;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire(true)
        ->autoconfigure(true)
        ->private();

    // Register all classes in src/ as services (except Entity etc.)
    $services->load('App\\', '../src/')
        ->exclude([
            '../src/DependencyInjection/',
            '../src/Entity/',
            '../src/Kernel.php',
        ]);

    // Controllers - must be public and tagged
    $services->load('App\\Controller\\', '../src/Controller/')
        ->public()
        ->tag('controller.service_arguments');

    // Only register UserCrudController explicitly because it has constructor dependencies
    $services->set(UserCrudController::class)
        ->public()
        ->tag('controller.service_arguments')
        ->arg('$passwordHasher', service(UserPasswordHasherInterface::class))
        ->arg('$mailer', service('mailer'))
        ->arg('$entityManager', service('doctrine.orm.entity_manager'))
        ->arg('$urlGenerator', service('router'));

    $services->set(RegistrationFormType::class);
    $services->set(ProfileFormType::class);
    $services->set(ChangePasswordType::class);
    $services->set(AddressType::class);
    $services->set(CheckoutAddressType::class);

    $services->set(LocaleSubscriber::class)
        ->tag('kernel.event_subscriber');

    $services->set(\App\Twig\CategoryExtension::class)
        ->arg('$categoryRepository', service(CategoryRepository::class))
        ->tag('twig.extension');

    $services->set(\App\Service\CartService::class)
        ->arg('$requestStack', service('request_stack'))
        ->arg('$bookRepository', service(BookRepository::class));

    $services->set(LoadDemoDataCommand::class)
        ->arg('$entityManager', service('doctrine.orm.entity_manager'))
        ->arg('$passwordHasher', service(UserPasswordHasherInterface::class))
        ->tag('console.command');

    $services->set(UserRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(AddressRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(AuthorRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(PublisherRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(CategoryRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(BookRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(CartRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(CartItemRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(OrderRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');

    $services->set(OrderItemRepository::class)
        ->arg('$registry', service('doctrine'))
        ->tag('doctrine.repository_service');
};

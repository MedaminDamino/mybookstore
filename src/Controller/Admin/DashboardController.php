<?php

namespace App\Controller\Admin;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Category;
use App\Entity\Order;
use App\Entity\Publisher;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_AGENT')]
class DashboardController extends AbstractDashboardController
{
    #[Route('/admin', name: 'admin')]
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('MyBookstore Admin');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa-solid fa-gauge');
        yield MenuItem::section('Catalog');
        yield MenuItem::linkToCrud('Authors', 'fa-solid fa-user-pen', Author::class);
        yield MenuItem::linkToCrud('Publishers', 'fa-solid fa-building', Publisher::class);
        yield MenuItem::linkToCrud('Categories', 'fa-solid fa-tags', Category::class);
        yield MenuItem::linkToCrud('Books', 'fa-solid fa-book', Book::class);
        yield MenuItem::section('Sales');
        yield MenuItem::linkToCrud('Orders', 'fa-solid fa-receipt', Order::class);
        yield MenuItem::section('Users');
        yield MenuItem::linkToCrud('Users', 'fa-solid fa-users', User::class)
            ->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToRoute('Back to site', 'fa-solid fa-store', 'home');
    }
}

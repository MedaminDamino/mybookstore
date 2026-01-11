<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class OrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')
                ->hideOnForm(),
            AssociationField::new('user'),
            ChoiceField::new('status')->setChoices([
                'Pending' => Order::STATUS_PENDING,
                'Confirmed' => Order::STATUS_CONFIRMED,
                'Shipped' => Order::STATUS_SHIPPED,
            ]),
            MoneyField::new('total')->setCurrency('TND'),
            TextField::new('status', 'Date Created')
                ->formatValue(function ($value, $entity) {
                    return $entity->getCreatedAt()->format('Y-m-d H:i:s');
                })
                ->onlyOnIndex(),
            AssociationField::new('items')->hideOnIndex(),
            
            TextField::new('shippingFullName')->hideOnIndex(),
            TextField::new('shippingPhone')->hideOnIndex(),
            TextField::new('shippingStreet')->hideOnIndex(),
            TextField::new('shippingCity')->hideOnIndex(),
            TextField::new('shippingZip')->hideOnIndex(),
            TextField::new('shippingCountry')->hideOnIndex(),
        ];
    }
}

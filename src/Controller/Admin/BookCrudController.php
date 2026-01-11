<?php

namespace App\Controller\Admin;

use App\Entity\Book;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use Symfony\Component\String\Slugger\SluggerInterface;
use Vich\UploaderBundle\Form\Type\VichImageType;

class BookCrudController extends AbstractCrudController
{

    public static function getEntityFqcn(): string
    {
        return Book::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $coverRequired = Crud::PAGE_NEW === $pageName;

        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('title'),
            TextField::new('slug')
                ->hideOnForm()
                ->setHelp('Auto-generated from title'),
            TextField::new('isbn'),
            MoneyField::new('price')->setCurrency('TND'),
            IntegerField::new('stock'),
            AssociationField::new('category'),
            AssociationField::new('publisher'),
            AssociationField::new('authors')->setFormTypeOption('by_reference', false),
            TextareaField::new('description')->hideOnIndex(),
            ImageField::new('coverImageName')
                ->setBasePath('/uploads/covers')
                ->setLabel('Cover')
                ->onlyOnIndex()
                ->setTemplatePath('admin/field/book_cover.html.twig'),
            ImageField::new('coverImageFile')
                ->setFormType(VichImageType::class)
                ->setLabel('Cover Image')
                ->onlyOnForms()
                ->setFormTypeOption('required', $coverRequired)
                ->setHelp('Upload a cover image (max 3MB). If not provided, default.jpg will be used.'),
        ];
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Book')
            ->setEntityLabelInPlural('Books')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }
}

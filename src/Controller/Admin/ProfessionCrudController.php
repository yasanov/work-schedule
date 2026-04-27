<?php

namespace App\Controller\Admin;

use App\Entity\Profession;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

final class ProfessionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Profession::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Профессия')
            ->setEntityLabelInPlural('Профессии')
            ->setPageTitle(Crud::PAGE_INDEX, 'Профессии')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $_pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield TextField::new('name', 'Название');
        yield BooleanField::new('isActive', 'Активна');
        yield DateTimeField::new('createdAt', 'Создана')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлена')->hideOnForm();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('name', 'Название'))
            ->add(BooleanFilter::new('isActive', 'Активна'));
    }

    public function createEntity(string $_entityFqcn): Profession
    {
        return new Profession('Новая профессия');
    }
}


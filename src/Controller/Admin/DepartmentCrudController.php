<?php

namespace App\Controller\Admin;

use App\Entity\Department;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

final class DepartmentCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Department::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Отдел')
            ->setEntityLabelInPlural('Отделы')
            ->setPageTitle(Crud::PAGE_INDEX, 'Отделы')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $_pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield TextField::new('name', 'Название');
        yield BooleanField::new('isActive', 'Активен');
        yield DateTimeField::new('createdAt', 'Создан')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлен')->hideOnForm();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('name', 'Название'))
            ->add(BooleanFilter::new('isActive', 'Активен'));
    }

    public function createEntity(string $_entityFqcn): Department
    {
        return new Department('Новый отдел');
    }
}


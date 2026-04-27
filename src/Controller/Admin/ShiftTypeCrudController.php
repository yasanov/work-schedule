<?php

namespace App\Controller\Admin;

use App\Entity\ShiftType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

final class ShiftTypeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ShiftType::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Тип смены')
            ->setEntityLabelInPlural('Типы смен')
            ->setPageTitle(Crud::PAGE_INDEX, 'Типы смен')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $_pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield TextField::new('name', 'Название');
        yield IntegerField::new('durationMinutes', 'Длительность (мин)');
        yield ColorField::new('color', 'Цвет')->setRequired(false);
        yield BooleanField::new('isActive', 'Активен');
        yield DateTimeField::new('createdAt', 'Создан')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлен')->hideOnForm();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('name', 'Название'))
            ->add(NumericFilter::new('durationMinutes', 'Длительность (мин)'))
            ->add(BooleanFilter::new('isActive', 'Активен'));
    }

    public function createEntity(string $_entityFqcn): ShiftType
    {
        return new ShiftType('Новый тип смены', 480);
    }
}


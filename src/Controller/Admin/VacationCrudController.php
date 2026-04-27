<?php

namespace App\Controller\Admin;

use App\Entity\Vacation;
use Doctrine\ORM\EntityRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

final class VacationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Vacation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Отпуск')
            ->setEntityLabelInPlural('Отпуска')
            ->setPageTitle(Crud::PAGE_INDEX, 'Отпуска')
            ->setDefaultSort(['startDate' => 'DESC']);
    }

    public function configureFields(string $_pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield AssociationField::new('users', 'Пользователи')
            ->setFormTypeOption('choice_label', 'fullName')
            ->setFormTypeOption('query_builder', static fn (EntityRepository $repository) => $repository->createQueryBuilder('entity')
                ->andWhere('entity.isActive = true')
                ->orderBy('entity.fullName', 'ASC'));
        yield DateField::new('startDate', 'Дата начала');
        yield DateField::new('endDate', 'Дата окончания');
        yield ArrayField::new('exDates', 'Исключения (YYYY-MM-DD)');
        yield TextareaField::new('comment', 'Комментарий')->setRequired(false);
        yield BooleanField::new('isActive', 'Активен');
        yield DateTimeField::new('createdAt', 'Создан')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлен')->hideOnForm();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('users', 'Пользователи'))
            ->add(DateTimeFilter::new('startDate', 'Дата начала'))
            ->add(DateTimeFilter::new('endDate', 'Дата окончания'))
            ->add(BooleanFilter::new('isActive', 'Активен'));
    }

    public function createEntity(string $_entityFqcn): Vacation
    {
        $start = new \DateTimeImmutable('today');

        return new Vacation($start, $start);
    }
}


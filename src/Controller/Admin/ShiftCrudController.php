<?php

namespace App\Controller\Admin;

use App\Entity\Shift;
use App\Entity\ShiftType;
use App\Repository\ShiftTypeRepository;
use Doctrine\ORM\EntityRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

final class ShiftCrudController extends AbstractCrudController
{
    public function __construct(private readonly ShiftTypeRepository $shiftTypeRepository)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Shift::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Смена')
            ->setEntityLabelInPlural('Смены')
            ->setPageTitle(Crud::PAGE_INDEX, 'Смены')
            ->setDefaultSort(['startAt' => 'DESC']);
    }

    public function configureFields(string $_pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield AssociationField::new('shiftType', 'Тип смены')
            ->setFormTypeOption('choice_label', 'name')
            ->setFormTypeOption('query_builder', static fn (EntityRepository $repository) => $repository->createQueryBuilder('entity')
                ->andWhere('entity.isActive = true')
                ->orderBy('entity.name', 'ASC'));
        yield AssociationField::new('users', 'Пользователи')
            ->setFormTypeOption('choice_label', 'fullName')
            ->setFormTypeOption('query_builder', static fn (EntityRepository $repository) => $repository->createQueryBuilder('entity')
                ->andWhere('entity.isActive = true')
                ->orderBy('entity.fullName', 'ASC'));
        yield DateTimeField::new('startAt', 'Начало');
        yield DateTimeField::new('endAt', 'Окончание');
        yield TextareaField::new('comment', 'Комментарий')->setRequired(false);
        yield BooleanField::new('isActive', 'Активна');
        yield DateTimeField::new('createdAt', 'Создана')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлена')->hideOnForm();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('shiftType', 'Тип смены'))
            ->add(EntityFilter::new('users', 'Пользователи'))
            ->add(DateTimeFilter::new('startAt', 'Начало'))
            ->add(DateTimeFilter::new('endAt', 'Окончание'))
            ->add(BooleanFilter::new('isActive', 'Активна'));
    }

    public function createEntity(string $_entityFqcn): Shift
    {
        $shiftType = $this->shiftTypeRepository->findOneBy(['isActive' => true]);
        if (!$shiftType instanceof ShiftType) {
            throw new \RuntimeException('Для создания смены сначала добавьте активный тип смены.');
        }

        $start = new \DateTimeImmutable('today 09:00');

        return new Shift($shiftType, $start, $start->modify('+8 hours'));
    }
}


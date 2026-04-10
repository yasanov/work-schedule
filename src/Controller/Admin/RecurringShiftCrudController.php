<?php

namespace App\Controller\Admin;

use App\Entity\RecurringShift;
use App\Entity\ShiftType;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TimeField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

final class RecurringShiftCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return RecurringShift::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Повторяющаяся смена')
            ->setEntityLabelInPlural('Повторяющиеся смены')
            ->setPageTitle(Crud::PAGE_INDEX, 'Повторяющиеся смены')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield AssociationField::new('shiftType', 'Тип смены')->setFormTypeOption('choice_label', 'name');
        yield AssociationField::new('users', 'Пользователи')->setFormTypeOption('choice_label', 'fullName');
        yield TimeField::new('startTime', 'Время начала');
        yield TimeField::new('endTime', 'Время окончания');
        yield TextField::new('timezone', 'Часовой пояс');
        yield TextField::new('rrule', 'RRULE');
        yield ArrayField::new('exDates', 'Исключения (ISO даты/дата-время)');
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
            ->add(TextFilter::new('timezone', 'Часовой пояс'))
            ->add(TextFilter::new('rrule', 'RRULE'))
            ->add(BooleanFilter::new('isActive', 'Активна'));
    }

    public function createEntity(string $entityFqcn): RecurringShift
    {
        $em = $this->container->get(EntityManagerInterface::class);
        $shiftType = $em->getRepository(ShiftType::class)->findOneBy(['isActive' => true]);
        if (!$shiftType instanceof ShiftType) {
            throw new \RuntimeException('Для создания повторяющейся смены сначала добавьте активный тип смены.');
        }

        return new RecurringShift(
            $shiftType,
            new \DateTimeImmutable('09:00'),
            new \DateTimeImmutable('17:00'),
            'FREQ=DAILY',
            'UTC',
        );
    }
}

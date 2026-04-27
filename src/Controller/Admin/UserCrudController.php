<?php

namespace App\Controller\Admin;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\User;
use App\Repository\DepartmentRepository;
use App\Repository\ProfessionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ProfessionRepository $professionRepository,
        private readonly DepartmentRepository $departmentRepository,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Пользователь')
            ->setEntityLabelInPlural('Пользователи')
            ->setPageTitle(Crud::PAGE_INDEX, 'Пользователи')
            ->setDefaultSort(['fullName' => 'ASC']);
    }

    public function configureFields(string $_pageName): iterable
    {
        yield IdField::new('id', 'ID')->onlyOnIndex();
        yield EmailField::new('email', 'Email');
        yield TextField::new('fullName', 'ФИО');
        yield DateField::new('birthday', 'День рождения');
        yield ChoiceField::new('roles', 'Роли')
            ->setChoices(['Пользователь' => 'ROLE_USER', 'Администратор' => 'ROLE_ADMIN'])
            ->allowMultipleChoices()
            ->renderExpanded(false)
            ->onlyOnForms();
        yield TextField::new('password', 'Пароль')
            ->setFormType(PasswordType::class)
            ->setRequired(true)
            ->onlyWhenCreating();
        yield ArrayField::new('roles', 'Роли')->onlyOnIndex();
        yield AssociationField::new('profession', 'Профессия')
            ->setFormTypeOption('choice_label', 'name')
            ->setFormTypeOption('query_builder', static fn (EntityRepository $repository) => $repository->createQueryBuilder('entity')
                ->andWhere('entity.isActive = true')
                ->orderBy('entity.name', 'ASC'));
        yield AssociationField::new('department', 'Отдел')
            ->setFormTypeOption('choice_label', 'name')
            ->setFormTypeOption('query_builder', static fn (EntityRepository $repository) => $repository->createQueryBuilder('entity')
                ->andWhere('entity.isActive = true')
                ->orderBy('entity.name', 'ASC'));
        yield BooleanField::new('isActive', 'Активен');
        yield DateTimeField::new('createdAt', 'Создан')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Обновлен')->hideOnForm();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(TextFilter::new('email', 'Email'))
            ->add(TextFilter::new('fullName', 'ФИО'))
            ->add(EntityFilter::new('profession', 'Профессия'))
            ->add(EntityFilter::new('department', 'Отдел'))
            ->add(BooleanFilter::new('isActive', 'Активен'));
    }

    public function createEntity(string $_entityFqcn): User
    {
        $profession = $this->professionRepository->findOneBy(['isActive' => true]);
        $department = $this->departmentRepository->findOneBy(['isActive' => true]);
        if (!$profession instanceof Profession || !$department instanceof Department) {
            throw new \RuntimeException('Для создания пользователя сначала добавьте активные профессию и отдел.');
        }

        return new User('new.user@example.com', 'Новый пользователь', $profession, $department);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            parent::persistEntity($entityManager, $entityInstance);

            return;
        }

        $plainPassword = $entityInstance->getPassword();
        if ('' === trim($plainPassword)) {
            throw new \RuntimeException('Пароль обязателен при создании пользователя.');
        }

        $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
        parent::persistEntity($entityManager, $entityInstance);
    }
}


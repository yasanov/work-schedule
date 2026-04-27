<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly AdminUrlGenerator $adminUrlGenerator)
    {
    }

    public function index(): RedirectResponse
    {
        return $this->redirect($this->adminUrlGenerator
            ->setController(UserCrudController::class)
            ->setAction(Action::INDEX)
            ->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Администрирование расписания');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Главная', 'fa fa-home');
        yield MenuItem::section('Справочники');
        yield MenuItem::linkTo(UserCrudController::class, 'Пользователи', 'fa fa-users');
        yield MenuItem::linkTo(ProfessionCrudController::class, 'Профессии', 'fa fa-briefcase');
        yield MenuItem::linkTo(DepartmentCrudController::class, 'Отделы', 'fa fa-building');
        yield MenuItem::linkTo(ShiftTypeCrudController::class, 'Типы смен', 'fa fa-tags');

        yield MenuItem::section('Расписание');
        yield MenuItem::linkTo(ShiftCrudController::class, 'Смены', 'fa fa-calendar-day');
        yield MenuItem::linkTo(RecurringShiftCrudController::class, 'Повторяющиеся смены', 'fa fa-repeat');
        yield MenuItem::linkTo(VacationCrudController::class, 'Отпуска', 'fa fa-umbrella-beach');
    }
}

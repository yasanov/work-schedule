<?php

namespace App\Controller\Admin;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\RecurringShift;
use App\Entity\Shift;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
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
        yield MenuItem::linkToCrud('Пользователи', 'fa fa-users', User::class);
        yield MenuItem::linkToCrud('Профессии', 'fa fa-briefcase', Profession::class);
        yield MenuItem::linkToCrud('Отделы', 'fa fa-building', Department::class);
        yield MenuItem::linkToCrud('Типы смен', 'fa fa-tags', ShiftType::class);

        yield MenuItem::section('Расписание');
        yield MenuItem::linkToCrud('Смены', 'fa fa-calendar-day', Shift::class);
        yield MenuItem::linkToCrud('Повторяющиеся смены', 'fa fa-repeat', RecurringShift::class);
        yield MenuItem::linkToCrud('Отпуска', 'fa fa-umbrella-beach', Vacation::class);
    }
}

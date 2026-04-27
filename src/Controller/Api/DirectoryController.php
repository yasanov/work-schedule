<?php

namespace App\Controller\Api;

use App\Service\DirectoryQueryFactory;
use App\Service\DirectoryReadService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class DirectoryController extends BaseApiController
{
    public function __construct(
        private readonly DirectoryReadService $directoryReadService,
        private readonly DirectoryQueryFactory $directoryQueryFactory,
    ) {
    }

    #[Route('/users', name: 'api_users_index', methods: ['GET'])]
    public function users(Request $request): Response
    {
        $payload = $this->directoryReadService->users($this->directoryQueryFactory->users($request->query->all()));

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/birthdays', name: 'api_birthdays_index', methods: ['GET'])]
    public function birthdays(Request $request): Response
    {
        $payload = $this->directoryReadService->birthdays($this->directoryQueryFactory->birthdays($request->query->all()));

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/vacations', name: 'api_vacations_index', methods: ['GET'])]
    public function vacations(Request $request): Response
    {
        $payload = $this->directoryReadService->vacations($this->directoryQueryFactory->vacations($request->query->all()));

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/shift-types', name: 'api_shift_types_index', methods: ['GET'])]
    public function shiftTypes(): Response
    {
        $items = $this->directoryReadService->shiftTypes();

        return $this->success($items);
    }

    #[Route('/departments', name: 'api_departments_index', methods: ['GET'])]
    public function departments(): Response
    {
        $items = $this->directoryReadService->departments();

        return $this->success($items);
    }

    #[Route('/professions', name: 'api_professions_index', methods: ['GET'])]
    public function professions(): Response
    {
        $items = $this->directoryReadService->professions();

        return $this->success($items);
    }
}


<?php

namespace App\Controller\Api;

use App\Service\ApiInputService;
use App\Service\ScheduleRequestService;
use App\Service\ScheduleService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/schedule')]
final class ScheduleController extends BaseApiController
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly ScheduleRequestService $scheduleRequestService,
        private readonly ApiInputService $apiInput,
    ) {
    }

    #[Route('', name: 'api_schedule_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = $this->scheduleRequestService->fromQuery($request->query->all());
        [$dateFrom, $dateTo] = $this->scheduleRequestService->dateRange($query);
        $items = $this->scheduleService->getSchedule($dateFrom, $dateTo, $query->filters());

        usort($items, static function (array $left, array $right) use ($query): int {
            $comparison = strcmp($left[$query->sort], $right[$query->sort]);

            return 'desc' === $query->direction ? -$comparison : $comparison;
        });

        $payload = $this->apiInput->paginate($items, $query->page, $query->perPage);

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/export.csv', name: 'api_schedule_export', methods: ['GET'])]
    public function export(Request $request): Response
    {
        $query = $this->scheduleRequestService->fromQuery($request->query->all());
        [$dateFrom, $dateTo] = $this->scheduleRequestService->dateRange($query);
        $items = $this->scheduleService->getSchedule($dateFrom, $dateTo, $query->filters());

        return new Response($this->scheduleRequestService->toCsv($items), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="schedule.csv"',
        ]);
    }
}


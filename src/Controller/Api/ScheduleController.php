<?php

namespace App\Controller\Api;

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
    ) {
    }

    #[Route('', name: 'api_schedule_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = $request->query->all();
        [$dateFrom, $dateTo] = $this->scheduleRequestService->dateRange($query);
        [$page, $perPage, $sort, $direction] = $this->scheduleRequestService->pagingAndSort($query);
        $items = $this->scheduleService->getSchedule($dateFrom, $dateTo, $this->scheduleRequestService->filters($query));

        usort($items, static function (array $left, array $right) use ($sort, $direction): int {
            $comparison = strcmp($left[$sort], $right[$sort]);

            return 'desc' === $direction ? -$comparison : $comparison;
        });

        $payload = [
            'items' => array_values(array_slice($items, ($page - 1) * $perPage, $perPage)),
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => count($items),
                'pages' => (int) ceil(count($items) / $perPage),
            ],
        ];

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/export.csv', name: 'api_schedule_export', methods: ['GET'])]
    public function export(Request $request): Response
    {
        $query = $request->query->all();
        [$dateFrom, $dateTo] = $this->scheduleRequestService->dateRange($query);
        $items = $this->scheduleService->getSchedule($dateFrom, $dateTo, $this->scheduleRequestService->filters($query));

        return new Response($this->scheduleRequestService->toCsv($items), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="schedule.csv"',
        ]);
    }
}

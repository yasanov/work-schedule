<?php

namespace App\Controller\Api;

use App\Api\ApiException;
use App\Service\ApiInputService;
use App\Service\ScheduleService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/schedule')]
final class ScheduleController extends BaseApiController
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly ApiInputService $apiInput,
    ) {
    }

    #[Route('', name: 'api_schedule_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $dateFromRaw = $request->query->get('dateFrom');
        $dateToRaw = $request->query->get('dateTo');
        if (!$dateFromRaw || !$dateToRaw) {
            throw new ApiException(400, 'Параметры "dateFrom" и "dateTo" обязательны.');
        }

        $dateFrom = $this->apiInput->requiredDate($dateFromRaw, 'dateFrom');
        $dateTo = $this->apiInput->requiredDate($dateToRaw, 'dateTo')->setTime(23, 59, 59);
        if ($dateFrom > $dateTo) {
            throw new ApiException(400, '"dateFrom" не может быть больше "dateTo".');
        }

        [$page, $perPage] = $this->apiInput->pagination($request->query->all());
        [$sort, $direction] = $this->apiInput->sort($request->query->all(), ['startAt', 'endAt'], 'startAt');
        $items = $this->scheduleService->getSchedule($dateFrom, $dateTo, array_filter([
            'userId' => $request->query->get('userId'),
            'professionId' => $request->query->get('professionId'),
            'departmentId' => $request->query->get('departmentId'),
            'shiftTypeId' => $request->query->get('shiftTypeId'),
        ]));

        usort($items, static function (array $left, array $right) use ($sort, $direction): int {
            $comparison = strcmp($left[$sort], $right[$sort]);

            return 'desc' === $direction ? -$comparison : $comparison;
        });

        $payload = $this->apiInput->paginate($items, $page, $perPage);

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/export.csv', name: 'api_schedule_export', methods: ['GET'])]
    public function export(Request $request): Response
    {
        $dateFromRaw = $request->query->get('dateFrom');
        $dateToRaw = $request->query->get('dateTo');
        if (!$dateFromRaw || !$dateToRaw) {
            throw new ApiException(400, 'Параметры "dateFrom" и "dateTo" обязательны.');
        }

        $items = $this->scheduleService->getSchedule(
            $this->apiInput->requiredDate($dateFromRaw, 'dateFrom'),
            $this->apiInput->requiredDate($dateToRaw, 'dateTo')->setTime(23, 59, 59),
            array_filter([
                'userId' => $request->query->get('userId'),
                'professionId' => $request->query->get('professionId'),
                'departmentId' => $request->query->get('departmentId'),
                'shiftTypeId' => $request->query->get('shiftTypeId'),
            ]),
        );

        $rows = ["id,sourceType,startAt,endAt,shiftType,users,comment"];
        foreach ($items as $item) {
            $shiftTypeName = is_array($item['shiftType'] ?? null) ? (string) ($item['shiftType']['name'] ?? '') : '';
            $rows[] = sprintf(
                '"%s","%s","%s","%s","%s","%s","%s"',
                $item['id'],
                $item['sourceType'],
                $item['startAt'],
                $item['endAt'],
                str_replace('"', '""', $shiftTypeName),
                str_replace('"', '""', implode('; ', array_map(static fn (array $user): string => $user['fullName'], $item['users']))),
                str_replace('"', '""', (string) ($item['comment'] ?? '')),
            );
        }

        return new Response(implode("\n", $rows), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="schedule.csv"',
        ]);
    }
}

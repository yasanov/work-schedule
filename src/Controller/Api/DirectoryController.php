<?php

namespace App\Controller\Api;

use App\Entity\Department;
use App\Entity\Profession;
use App\Entity\ShiftType;
use App\Entity\User;
use App\Entity\Vacation;
use App\Service\ApiInputService;
use App\Service\ApiViewService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class DirectoryController extends BaseApiController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ApiInputService $apiInput,
        private readonly ApiViewService $apiView,
    ) {
    }

    #[Route('/users', name: 'api_users_index', methods: ['GET'])]
    public function users(Request $request): Response
    {
        [$page, $perPage] = $this->apiInput->pagination($request->query->all());
        [$sort, $direction] = $this->apiInput->sort($request->query->all(), ['fullName', 'birthday'], 'fullName');

        $qb = $this->entityManager->createQueryBuilder()
            ->select('u', 'p', 'd')
            ->from(User::class, 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');

        if ($professionId = $request->query->get('professionId')) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $professionId);
        }

        if ($departmentId = $request->query->get('departmentId')) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $departmentId);
        }

        if ($search = trim((string) $request->query->get('search', ''))) {
            $qb->andWhere('LOWER(u.fullName) LIKE :search OR LOWER(u.email) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($search).'%');
        }

        $users = array_values(array_filter(
            $qb->getQuery()->getResult(),
            static fn (User $user): bool => !in_array('ROLE_ADMIN', $user->getRoles(), true),
        ));

        usort($users, function (User $left, User $right) use ($sort, $direction): int {
            $leftValue = 'birthday' === $sort ? $left->getBirthday()?->format('Y-m-d') ?? '' : $left->getFullName();
            $rightValue = 'birthday' === $sort ? $right->getBirthday()?->format('Y-m-d') ?? '' : $right->getFullName();

            return 'desc' === $direction ? strcmp($rightValue, $leftValue) : strcmp($leftValue, $rightValue);
        });

        $payload = $this->apiInput->paginate(array_map($this->apiView->publicUser(...), $users), $page, $perPage);

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/birthdays', name: 'api_birthdays_index', methods: ['GET'])]
    public function birthdays(Request $request): Response
    {
        [$page, $perPage] = $this->apiInput->pagination($request->query->all());
        [$sort, $direction] = $this->apiInput->sort($request->query->all(), ['birthday', 'fullName'], 'birthday');

        $qb = $this->entityManager->createQueryBuilder()
            ->select('u', 'p', 'd')
            ->from(User::class, 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true')
            ->andWhere('u.birthday IS NOT NULL');

        if ($userId = $request->query->get('userId')) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $userId);
        }

        if ($professionId = $request->query->get('professionId')) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $professionId);
        }

        if ($departmentId = $request->query->get('departmentId')) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $departmentId);
        }

        $dateFrom = $this->apiInput->optionalDate($request->query->get('dateFrom'), 'dateFrom');
        $dateTo = $this->apiInput->optionalDate($request->query->get('dateTo'), 'dateTo');

        $users = array_values(array_filter(
            $qb->getQuery()->getResult(),
            static fn (User $user): bool => !in_array('ROLE_ADMIN', $user->getRoles(), true),
        ));

        if ($dateFrom || $dateTo) {
            $users = array_values(array_filter($users, static function (User $user) use ($dateFrom, $dateTo): bool {
                $birthday = $user->getBirthday();
                if (null === $birthday) {
                    return false;
                }

                if ($dateFrom && $birthday < $dateFrom) {
                    return false;
                }

                if ($dateTo && $birthday > $dateTo) {
                    return false;
                }

                return true;
            }));
        }

        usort($users, function (User $left, User $right) use ($sort, $direction): int {
            $leftValue = 'fullName' === $sort ? $left->getFullName() : $left->getBirthday()?->format('Y-m-d') ?? '';
            $rightValue = 'fullName' === $sort ? $right->getFullName() : $right->getBirthday()?->format('Y-m-d') ?? '';

            return 'desc' === $direction ? strcmp($rightValue, $leftValue) : strcmp($leftValue, $rightValue);
        });

        $items = array_map(static fn (array $user): array => [
            'user' => $user,
            'birthday' => $user['birthday'],
        ], array_map($this->apiView->publicUser(...), $users));

        $payload = $this->apiInput->paginate($items, $page, $perPage);

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/vacations', name: 'api_vacations_index', methods: ['GET'])]
    public function vacations(Request $request): Response
    {
        [$page, $perPage] = $this->apiInput->pagination($request->query->all());
        [$sort, $direction] = $this->apiInput->sort($request->query->all(), ['startDate', 'endDate'], 'startDate');

        $qb = $this->entityManager->createQueryBuilder()
            ->select('v')
            ->from(Vacation::class, 'v')
            ->join('v.users', 'u')
            ->join('u.profession', 'p')
            ->join('u.department', 'd')
            ->where('v.isActive = true')
            ->andWhere('u.isActive = true')
            ->andWhere('p.isActive = true')
            ->andWhere('d.isActive = true');

        if ($userId = $request->query->get('userId')) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $userId);
        }

        if ($professionId = $request->query->get('professionId')) {
            $qb->andWhere('p.id = :professionId')->setParameter('professionId', $professionId);
        }

        if ($departmentId = $request->query->get('departmentId')) {
            $qb->andWhere('d.id = :departmentId')->setParameter('departmentId', $departmentId);
        }

        $dateFrom = $this->apiInput->optionalDate($request->query->get('dateFrom'), 'dateFrom');
        $dateTo = $this->apiInput->optionalDate($request->query->get('dateTo'), 'dateTo');

        if ($dateFrom) {
            $qb->andWhere('v.endDate >= :dateFrom')->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo) {
            $qb->andWhere('v.startDate <= :dateTo')->setParameter('dateTo', $dateTo);
        }

        $items = array_map($this->apiView->vacation(...), $qb->getQuery()->getResult());
        usort($items, static function (array $left, array $right) use ($sort, $direction): int {
            $comparison = strcmp($left[$sort], $right[$sort]);

            return 'desc' === $direction ? -$comparison : $comparison;
        });

        $payload = $this->apiInput->paginate($items, $page, $perPage);

        return $this->success($payload['items'], $payload['meta']);
    }

    #[Route('/shift-types', name: 'api_shift_types_index', methods: ['GET'])]
    public function shiftTypes(): Response
    {
        $items = array_map(
            $this->apiView->shiftType(...),
            $this->entityManager->getRepository(ShiftType::class)->findBy(['isActive' => true], ['name' => 'ASC']),
        );

        return $this->success($items);
    }

    #[Route('/departments', name: 'api_departments_index', methods: ['GET'])]
    public function departments(): Response
    {
        $items = array_map(
            $this->apiView->department(...),
            $this->entityManager->getRepository(Department::class)->findBy(['isActive' => true], ['name' => 'ASC']),
        );

        return $this->success($items);
    }

    #[Route('/professions', name: 'api_professions_index', methods: ['GET'])]
    public function professions(): Response
    {
        $items = array_map(
            $this->apiView->profession(...),
            $this->entityManager->getRepository(Profession::class)->findBy(['isActive' => true], ['name' => 'ASC']),
        );

        return $this->success($items);
    }
}

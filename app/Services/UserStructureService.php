<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

class UserStructureService
{
    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    public function analytics(
        ?string $role = null,
        ?string $sexe = null,
        ?int $centreId = null,
        ?int $bacentaId = null
    ): array {
        return $this->users->structureAnalytics($role, $sexe, $centreId, $bacentaId);
    }
}

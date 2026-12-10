<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Dtos\Support;

use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\IdListPage;
use Illuminate\Database\Eloquent\Builder;

/**
 * The records of one type an assignee holds or shares, one page of them by record id.
 *
 * @deprecated
 */
final readonly class HeldRecordSelection
{
    /**
     * @param  array<string, Builder<*>>  $shared  the holders the assignee shares work with, by holder type
     */
    public function __construct(
        public AssigneeIdentity $holder,
        public array $shared,
        public string $recordType,
        public IdListPage $page,
    ) {}
}

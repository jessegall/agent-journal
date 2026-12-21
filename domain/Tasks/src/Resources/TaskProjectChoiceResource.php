<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;

/**
 * The projects a user chose for older tasks at once.
 */
#[Generated('resource-shapes')]
final class TaskProjectChoiceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  array<string, int>  $taskChanges
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly array $taskChanges,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Models\Concerns;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\Support\TaskActivity;

/**
 * @deprecated
 */
trait HasTaskActivity
{
    protected function taskActivity(): TaskActivity
    {
        $actor = ActorReference::fromStored($this->actor_type, $this->actor_id);
        $createdAt = CarbonImmutable::parse($this->created_at);

        return new TaskActivity(
            $this->id,
            $actor,
            $this->sequence,
            $createdAt,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Models\Concerns;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskActivity;

trait HasTaskActivity
{
    protected function taskActivity(): TaskActivity
    {
        return new TaskActivity(
            $this->id,
            ActorReference::fromStored($this->actor_type, $this->actor_id),
            $this->sequence,
            CarbonImmutable::parse($this->created_at),
        );
    }
}

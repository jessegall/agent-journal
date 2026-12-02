<?php

declare(strict_types=1);

namespace Tests\Unit\Assignments;

use App\Access\Models\User;
use App\Actors\SystemActor;
use App\Agents\Models\Agent;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Exceptions\AssignmentTypeUnavailable;
use Tests\TestCase;

/**
 * Whether an actor may take work automatically now: an agent while it is not retired and one of its sessions runs,
 * a user whenever the journal admits them, and the engine never.
 */
final class AutoAssignmentActivityTest extends TestCase
{
    public function test_the_engine_has_no_activity(): void
    {
        $this->expectException(AssignmentTypeUnavailable::class);

        $this->app->make(AssignmentProviders::class)->activity(SystemActor::storedType());
    }
}

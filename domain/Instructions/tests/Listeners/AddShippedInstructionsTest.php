<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Listeners;

use App\Events\UserCreated;
use Domain\Instructions\Listeners\AddShippedInstructions;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddShippedInstructions::class)]
final class AddShippedInstructionsTest extends EngineTestCase
{
    use ShipsInstructions;

    public function test_the_first_user_brings_the_records(): void
    {
        $user = $this->actingOwner();

        $this->app->make(AddShippedInstructions::class)->handle(new UserCreated($user->actorId()));

        $this->assertSame(1, ShippedInstruction::query()->shippedAs('access')->count());
    }
}

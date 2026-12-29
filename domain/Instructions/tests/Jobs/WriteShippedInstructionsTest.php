<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Jobs;

use Domain\Instructions\Jobs\WriteShippedInstructions;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteShippedInstructions::class)]
final class WriteShippedInstructionsTest extends EngineTestCase
{
    use ShipsInstructions;

    public function test_each_shipped_piece_gets_one_record(): void
    {
        $this->actingOwner();

        $job = new WriteShippedInstructions();
        $this->app->call([$job, 'handle']);

        $written = ShippedInstruction::query()->count();

        $this->app->call([$job, 'handle']);

        $this->assertGreaterThan(0, $written);
        $this->assertSame($written, ShippedInstruction::query()->count());
    }
}

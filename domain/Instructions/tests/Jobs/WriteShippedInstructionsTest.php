<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Jobs;

use Domain\Instructions\Jobs\WriteShippedInstructions;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Shipping\ShippedInstructionWriter;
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
        $job->handle($this->app->make(ShippedInstructionWriter::class));

        $written = ShippedInstruction::query()->count();

        $job->handle($this->app->make(ShippedInstructionWriter::class));

        $this->assertGreaterThan(0, $written);
        $this->assertSame($written, ShippedInstruction::query()->count());
    }
}

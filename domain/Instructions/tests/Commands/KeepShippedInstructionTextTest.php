<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\ShippedText;
use Domain\Instructions\Commands\KeepShippedInstructionText\KeepShippedInstructionTextCommand;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepShippedInstructionTextCommand::class)]
final class KeepShippedInstructionTextTest extends EngineTestCase
{
    use ShipsInstructions;

    #[WritesRecords('a record that was offered a newer text, which only an update of the journal brings')]
    public function test_a_new_version_leaves_the_users_text_and_is_answered_once(): void
    {
        $this->actingOwner();

        $instruction = $this->access();

        $this->rewrite($instruction, 'Mine.');

        $changed = ShippedInstruction::query()->findOrFail($instruction->id);
        $changed->forceFill(['offered_digests' => ['text' => ShippedText::digestOf('Newer.')]])->save();

        $this->assertSame(['text'], $changed->partsWithNewVersion());

        $this->dispatch(new KeepShippedInstructionTextCommand($instruction->id, ShippedPartsData::new(['text'])));

        $kept = ShippedInstruction::query()->findOrFail($instruction->id);

        $this->assertStringEndsWith("\n\nMine.", $kept->body);
        $this->assertSame([], $kept->partsWithNewVersion());
    }
}

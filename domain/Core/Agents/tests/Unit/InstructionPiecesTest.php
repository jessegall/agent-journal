<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use Domain\Core\Agents\Dto\InstructionPieces;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionPieces::class)]
final class InstructionPiecesTest extends EngineTestCase
{
    public function test_only_a_new_or_changed_piece_is_given_and_one_that_is_gone_is_named(): void
    {
        $read = InstructionPieces::ofText("=== access ===\n\nAsk.\n\n=== shell ===\n\nWait.\n\n=== dock ===\n\nDock.");
        $now = InstructionPieces::ofText("=== access ===\n\nAsk.\n\n=== shell ===\n\nGo on.\n\n=== tasks ===\n\nStart.");

        $this->assertSame(
            "=== shell ===\n\nGo on.\n\n=== tasks ===\n\nStart.",
            $now->changedSince($read->digests()),
        );

        $this->assertSame(['dock'], $now->goneSince($read->digests()));
        $this->assertSame('', $read->changedSince($read->digests()));
    }
}

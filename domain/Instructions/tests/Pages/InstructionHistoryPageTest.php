<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\InstructionHistoryPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionHistoryPage::class)]
final class InstructionHistoryPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_newest_version_stands_first(): void
    {
        $instruction = $this->instruction();

        $this->writeLater($instruction, 'Second text.');

        $this->get(route('instructions.history', $instruction->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('versions', 2)
            ->where('versions.0.detail', __('core.editor.now'))
            ->where('versions.1.href', route('instructions.revision', [
                'instruction' => $instruction->id,
                'revision' => 1,
            ])));
    }
}

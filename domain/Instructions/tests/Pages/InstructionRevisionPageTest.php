<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\InstructionRevisionPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionRevisionPage::class)]
final class InstructionRevisionPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_an_earlier_version_is_only_read_and_can_be_restored(): void
    {
        $instruction = $this->instruction();

        $this->writeLater($instruction, 'Second text.');

        $href = route('instructions.revision', [
            'instruction' => $instruction->id,
            'revision' => 1,
        ]);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.body', self::BODY)
            ->where('textAddress.saveHref', null));

        $this->from($href)
            ->post($page->inertiaProps('text.primaryAction.href'))
            ->assertRedirect(route('instructions.show', $instruction->id));
    }
}

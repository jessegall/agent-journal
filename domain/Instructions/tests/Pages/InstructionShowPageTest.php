<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(InstructionShowPage::class)]
final class InstructionShowPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_an_instruction_opens_on_its_full_page_and_is_saved_there(): void
    {
        $instruction = $this->instruction();
        $href = route('instructions.show', $instruction->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('editor/Editor')
            ->where('text.title', self::NAME)
            ->where('text.titleName', 'name')
            ->where('text.body', self::BODY)
            ->where('text.primaryAction', null)
            ->has('panels', 3)
            ->where('breadcrumbs.0.href', route('instructions.index')));

        $text = $page->inertiaProps('text');

        $this->from($href)->post($text['saveHref'], [
            'name' => 'Deploys',
            'body' => 'Tag it, then push.',
            'textVersion' => $text['textVersion'],
        ])->assertRedirect($href);

        $this->assertDatabaseHas('user_instructions', [
            'id' => $instruction->id,
            'name' => 'Deploys',
            'body' => 'Tag it, then push.',
        ]);
    }

    public function test_a_draft_opens_for_its_drafter_alone(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftUserInstructionCommand());
        $href = route('instructions.show', $draft->id);

        $this->dispatch(
            new UpdateUserInstructionCommand($draft->id, UpdateUserInstructionData::new(body: 'Half a thought.')),
        );

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.authorLine', __('core.editor.draft_line'))
            ->where('text.primaryAction.label', __('core.editor.actions.publish')));

        $this->withExceptionHandling()->actingAs($this->newActor())->get($href)->assertNotFound();
    }
}

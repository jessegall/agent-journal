<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Domain\Instructions\Tests\Support\SeedsProposals;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionShowPage::class)]
final class InstructionShowPageTest extends EngineTestCase
{
    use SeedsInstructions;
    use SeedsProposals;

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
            ->where('panels.0.key', 'history')
            ->where('panels', static fn (Collection $panels): bool => $panels->pluck('key')->contains('details'))
            ->where('breadcrumbs.0.href', route('instructions.index')));

        $text = $page->inertiaProps('text');
        $saveHref = $page->inertiaProps('textAddress.saveHref');

        $this->from($href)->post($saveHref, [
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

    public function test_a_proposal_opens_from_the_old_address_of_a_rule_and_offers_approve(): void
    {
        $this->actor();

        $proposal = $this->proposedBy($this->agentActor());
        $href = route('instructions.show', $proposal->id);

        $this->get("/rules/{$proposal->id}")->assertRedirect("/instructions/{$proposal->id}");

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.shownTitle', $proposal->body)
            ->where('text.primaryAction.label', __('instructions.actions.approve')));
    }

    public function test_a_change_an_agent_proposes_is_read_against_the_text_that_holds(): void
    {
        $held = $this->instruction();
        $change = new UpdateUserInstructionCommand($held->id, UpdateUserInstructionData::new(body: 'Say it in one line.'));

        $this->asActor($this->agentActor(), fn () => $this->dispatch($change));

        $proposal = UserInstruction::query()->whereKeyNot($held->id)->sole();

        $this->get(route('instructions.details', $proposal->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.previousBody', self::BODY)
            ->where('text.body', 'Say it in one line.')
            ->where('textAddress.saveHref', null)
            ->where('details.1.value', __('instructions.list_item.number', ['number' => $held->number])));
    }
}

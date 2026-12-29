<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\Commands\RefuseUserInstruction\RefuseUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Http\Dialogs\InstructionPreviewDialog;
use Domain\Instructions\Http\Pages\InstructionsIndexPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Domain\Instructions\Tests\Support\SeedsProposals;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionsIndexPage::class)]
final class InstructionsIndexPageTest extends EngineTestCase
{
    use SeedsInstructions;
    use SeedsProposals;

    public function test_the_list_shows_the_pieces_and_offers_a_new_one(): void
    {
        $instruction = $this->instruction();

        $this->get('/instructions')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.key', $instruction->id)
            ->where(
                'frame.actions.primary.href',
                ReaderActionAddress::withoutRecord(DraftUserInstructionCommand::class, ReaderActionAddress::QUIET),
            )
            ->missing('reader')
            ->where('landing.line', __('instructions.shipped.subtitle'))
            ->where('landing.sections.0.title', __('instructions.shipped.title'))
            ->where('landing.sections.0.lines.0.text', 'Access')
            ->where(
                'landing.sections.0.lines.0.line',
                fn (string $line): bool => $line !== '' && ! str_contains($line, '#'),
            )
            ->where('landing.sections.0.lines.0.href', route('instructions.built-in', 'access')));
    }

    public function test_a_user_without_instructions_of_their_own_finds_the_built_in_ones(): void
    {
        $this->actor();

        $this->get('/instructions')->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->where('results.isBlank', false)
            ->where('landing.sections.0.title', __('instructions.shipped.title'))
            ->where('landing.sections.0.lines.0.href', route('instructions.built-in', 'access')));
    }

    public function test_a_built_in_instruction_has_a_name_with_a_capital_and_a_preview_of_words_alone(): void
    {
        $this->actor();

        $isWords = static fn (array $piece): bool => ucfirst($piece['text']) === $piece['text']
            && preg_match('/^[#>*-] |^##|\{\{/', $piece['line'] ?? '') === 0;

        $this->get('/instructions')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('landing.sections.0.lines', static fn (Collection $pieces): bool => $pieces->every($isWords)));
    }

    public function test_what_needs_the_user_stands_above_what_holds_and_the_refused_are_folded(): void
    {
        $held = $this->instruction();
        $agent = $this->agentActor();
        $refused = $this->proposedBy($agent);

        $this->dispatch(new RefuseUserInstructionCommand($refused->id));

        $data = UpdateUserInstructionData::new(body: 'Answer in one sentence.');

        $this->asActor($agent, fn () => $this->dispatch(new UpdateUserInstructionCommand($held->id, $data)));

        $number = $held->number;
        $change = __('instructions.list_item.change', ['number' => $number]);

        $this->get('/instructions')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 3)
            ->where('results.items.0.line', fn (string $line): bool => str_contains($line, $change))
            ->where('results.items.1.key', $held->id)
            ->where('results.items.2.key', $refused->id)
            ->where('results.sections.0.key', InstructionStatus::Proposed->value)
            ->where('results.sections.2.isFolded', true));
    }

    public function test_the_old_address_of_the_rules_leads_here(): void
    {
        $this->actor();

        $this->get('/rules')->assertRedirect('/instructions');
    }

    public function test_the_preview_shows_what_the_chosen_agent_reads_and_is_read_only_on_its_reload(): void
    {
        $this->actor();

        $ada = $this->agentNamed('Ada');
        $grace = $this->agentNamed('Grace');

        $this->assertDialog('/instructions', DialogReferenceData::to(
            InstructionPreviewDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.agentId', $grace->actorId())
            ->where('dialog.agents', fn (
                Collection $agents,
            ): bool => $agents->pluck('label')->sort()->values()->all() === ['Ada', 'Grace'])
            ->where('dialog.pieces.0.key', 'access')
            ->where('dialog.pieces.0.label', 'Access')
            ->where('dialog.pieces.0.source', __('core.instructions.section.journal')), ['agent' => $grace->actorId()]);

        $this->assertNotSame($ada->actorId(), $grace->actorId());
    }

    public function test_the_preview_offers_only_agents_of_the_viewer_and_refuses_one_of_another_user(): void
    {
        $this->actor();

        $other = $this->agentNamed('Ada');

        $this->actor();

        $own = $this->agentNamed('Grace');

        $this->assertDialog(
            '/instructions',
            DialogReferenceData::to(InstructionPreviewDialog::class),
            fn (AssertableInertia $dialog) => $dialog
                ->where('dialog.agentId', $own->actorId())
                ->has('dialog.agents', 1)
                ->where('dialog.agents.0.label', 'Grace'),
            ['agent' => $other->actorId()],
        );
    }

    /**
     * A new agent of the name.
     */
    private function agentNamed(string $name): Actor
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: $name),
            ),
        );

        return $agent;
    }
}

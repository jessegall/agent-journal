<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\InstructionPreviewData;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Instructions\Http\Pages\InstructionsIndexPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(InstructionsIndexPage::class)]
final class InstructionsIndexPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_list_shows_the_pieces_and_offers_a_new_one_with_the_placeholders(): void
    {
        $instruction = $this->instruction();

        $this->get('/instructions')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('results.items.0.key', $instruction->id)
            ->where('frame.forms.0.fields.1.type', 'markdown')
            ->where(
                'frame.forms.0.fields.1.options',
                fn (Collection $options): bool => $options->contains('value', 'agent.name'),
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

    public function test_the_preview_shows_what_the_chosen_agent_reads_and_is_read_only_on_its_reload(): void
    {
        $this->actor();

        $ada = $this->agentNamed('Ada');
        $grace = $this->agentNamed('Grace');

        $this->get('/instructions')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.dialogs.0.dialog.key', DialogReferenceData::to(InstructionPreviewData::class)->key)
            ->missing('preview'));

        $this->get("/instructions?agent={$grace->actorId()}")->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('preview', fn (AssertableInertia $reload) => $reload
                ->where('preview.agentId', $grace->actorId())
                ->where('preview.agents', fn (
                    Collection $agents,
                ): bool => $agents->pluck('label')->sort()->values()->all() === ['Ada', 'Grace'])
                ->where('preview.pieces.0.key', 'access')
                ->where('preview.pieces.0.label', 'Access')
                ->where('preview.pieces.0.source', __('core.instructions.section.journal'))));

        $this->assertNotSame($ada->actorId(), $grace->actorId());
    }

    /**
     * A new agent of the name.
     */
    private function agentNamed(string $name): Actor
    {
        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agent->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: $name),
            ),
        );

        return $agent;
    }
}

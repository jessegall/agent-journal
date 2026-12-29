<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\DialogReferenceData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Domain\Tasks\Http\Dialogs\NewTaskForHolderDialog;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(NewTaskDialog::class)]
final class NewTaskDialogTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsOnlineAgents;

    public function test_it_offers_the_viewer_anyone_and_the_first_20_agents_and_searches_the_others_by_name(): void
    {
        $this->shareOneAccount();
        $first = $this->agentNamed('Needle');

        for ($number = 1; $number <= 20; $number++) {
            $this->agentOnModel('gpt-6.1-terra');
        }

        $dialog = DialogReferenceData::to(NewTaskDialog::class);

        $this->assertDialog('/tasks', $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.fields.3.name', 'holder')
            ->has('dialog.fields.3.options', 22)
            ->where('dialog.fields.3.searchesServer', true));

        $this->assertDialog('/tasks', $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.fields.3.options', 1)
            ->where('dialog.fields.3.options.0.value', $first->actorId())
            ->where('dialog.fields.3.searchesServer', true), ['words' => 'needle']);

        $this->assertDialog('/tasks', $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.fields.3.options', 23)
            ->where(
                'dialog.fields.3.options',
                static fn (Collection $options): bool => $options->contains('value', $first->actorId()),
            ), ['chosen' => $first->actorId()]);
    }

    public function test_a_search_finds_an_agent_by_the_name_of_its_chat(): void
    {
        $agent = $this->agentNamed('Ada');
        $this->openInbox('Billing', [$this->app->make(CurrentActor::class)->actor(), $agent]);

        $this->assertDialog('/tasks', DialogReferenceData::to(NewTaskDialog::class), fn (AssertableInertia $page) => $page
            ->has('dialog.fields.3.options', 1)
            ->where('dialog.fields.3.options.0.value', $agent->actorId()), ['words' => 'billing']);
    }

    public function test_the_dialog_of_an_actor_starts_with_it_as_holder_and_sends_no_search_for_a_few(): void
    {
        $agent = $this->agentNamed('Ada');
        $dialog = DialogReferenceData::forRecord(NewTaskForHolderDialog::class, $agent->actorId());

        $this->assertDialog('/tasks', $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.fields.3.value', $agent->actorId())
            ->has('dialog.fields.3.options', 3)
            ->missing('dialog.fields.3.searchesServer'));
    }

    public function test_it_asks_as_many_questions_with_3_agents_as_with_60(): void
    {
        $this->shareOneAccount();
        $this->agents(3);
        $this->questionsOfDialog();
        $few = $this->questionsOfDialog();
        $this->agents(57);
        $this->questionsOfDialog();
        $many = $this->questionsOfDialog();

        $this->assertSame($few, $many);
    }

    /**
     * Makes this many more agents.
     */
    private function agents(int $count): void
    {
        for ($number = 1; $number <= $count; $number++) {
            $this->agentOnModel('gpt-6.1-terra');
        }
    }

    /**
     * The tables reading the dialog asks, one for each question.
     *
     * @return list<string>
     */
    private function questionsOfDialog(): array
    {
        $dialog = DialogReferenceData::to(NewTaskDialog::class);

        return $this->tablesAskedBy(fn () => $this->assertDialog('/tasks', $dialog, static fn () => null));
    }

    /**
     * A new agent with the name.
     */
    private function agentNamed(string $name): Actor
    {
        $agent = $this->agentOnModel('gpt-6.1-terra');
        $found = $this->app->make(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->first();

        $this->dispatch(new UpdateAgentCommand($found->id, UpdateAgentData::new(name: $name)));

        return $agent;
    }
}

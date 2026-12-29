<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Http\Data\ReaderChoiceData;
use Domain\Chat\Http\AgentCompactionSetting;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordUsedCompactWindow\RecordUsedCompactWindowCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\ContextSizeReader;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentCompactionSetting::class)]
final class AgentCompactionSettingTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_agent_compacts_after_a_window_that_its_model_takes(): void
    {
        $actorId = $this->codexAgent(Model::Sol);
        $choices = $this->choicesOf($actorId);

        $this->assertSame(['Auto', '100k', '200k', '300k', '400k'], self::labelsOf($choices));
        $this->assertSame([true, false, false, false, false], array_column($choices, 'isCurrent'));

        $this->from('/chats')->post($choices[2]->action->href->get())->assertRedirect('/chats');

        $this->assertDatabaseHas('agents', ['actor_id' => $actorId, 'compact_window' => 200_000]);
        $this->assertSame(
            [false, false, true, false, false],
            array_column($this->choicesOf($actorId), 'isCurrent'),
        );
    }

    public function test_an_agent_on_claude_has_the_windows_claude_code_offers(): void
    {
        $agent = $this->dispatch(new CreateAgentCommand(
            $this->heldAccount(new ClaudeAccountProvider(), 'Main'),
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'opus', effort: 'low', name: 'Ada'),
        ));

        $this->assertSame(
            ['Auto', '400k', '500k', '600k', '700k', '800k', '900k', '1M'],
            self::labelsOf($this->choicesOf($agent->actorId())),
        );
    }

    #[WritesRecords('an agent keeps a window that was chosen before its driver said which ones it takes')]
    public function test_a_window_too_large_for_the_model_counts_as_the_largest_it_takes_and_says_so(): void
    {
        $actorId = $this->codexAgent(Model::Luna);

        Agent::query()->forActorId($actorId)->update(['compact_window' => 700_000]);

        $choices = $this->choicesOf($actorId);

        $this->assertSame([false, false, true], array_column($choices, 'isCurrent'));
        $this->assertSame(__('chat.agent_compaction.largest', ['size' => '200k', 'model' => Model::Luna->label()]), $choices[2]->action->label);
        $this->assertSame(200_000, $this->app->make(ContextSizeReader::class)->ofActor($actorId)->tokens);

        $this->dispatch(new UpdateAgentCommand($this->agentOf($actorId)->id, UpdateAgentData::new(name: 'Grace')));

        $this->assertDatabaseHas('agents', ['actor_id' => $actorId, 'name' => 'Grace', 'compact_window' => 700_000]);
    }

    public function test_an_agent_shows_the_size_of_the_main_agent_and_how_far_its_model_takes_it(): void
    {
        $parent = $this->agentOf($this->codexAgent(Model::Sol));
        $child = $this->agentOf($this->codexAgent(Model::Luna, 'Second'));
        $inbox = $this->openInbox('Work', [$parent, $child]);
        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Read the routes.', $data);

        $this->asActor($parent, fn () => $this->dispatch($command));
        $this->dispatch(new UpdateAgentCommand($parent->id, UpdateAgentData::new(compactWindow: 200_000)));

        $inherited = $this->choicesOf($child->actorId)[0];

        $this->assertSame(__('chat.agent_compaction.of_main_agent', ['size' => '200k']), $inherited->action->label);
        $this->assertTrue($inherited->isCurrent);

        $this->dispatch(new UpdateAgentCommand($parent->id, UpdateAgentData::new(compactWindow: 400_000)));

        $capped = ['size' => '200k', 'model' => Model::Luna->label()];

        $this->assertSame(
            __('chat.agent_compaction.largest', $capped),
            $this->choicesOf($child->actorId)[0]->action->label,
        );
    }

    public function test_an_agent_in_a_terminal_has_the_choice_too_with_a_window_it_was_given_there(): void
    {
        $agent = $this->dispatch(new CreateAgentCommand(
            $this->accountId(),
            CreateAgentData::new(driver: TerminalDriver::class, model: 'opus', effort: 'low', name: 'Ada'),
        ));

        $this->dispatch(new RecordUsedCompactWindowCommand($agent->id, 250_000, isChosen: true));

        $choices = $this->choicesOf($agent->actorId());

        $this->assertSame(
            ['Auto', '250k', '400k', '500k', '600k', '700k', '800k', '900k', '1M'],
            self::labelsOf($choices),
        );
        $this->assertTrue($choices[1]->isCurrent);
    }

    public function test_a_window_that_is_not_offered_is_refused(): void
    {
        $agent = $this->agentOf($this->codexAgent(Model::Luna));

        $this->expectException(DriverSettingRefused::class);

        $this->dispatch(new UpdateAgentCommand($agent->id, UpdateAgentData::new(compactWindow: 400_000)));
    }

    /**
     * The actor id of a new agent on Codex with the model.
     */
    private function codexAgent(Model $model, string $account = 'Main'): string
    {
        $this->actor();

        $agent = $this->dispatch(new CreateAgentCommand($this->codexAccount($account), CreateAgentData::new(
            driver: AppServerDriver::class,
            model: $model->value,
            effort: 'low',
            name: 'Ada',
        )));

        return $agent->actorId();
    }

    /**
     * The words of the choices.
     *
     * @param  list<ReaderChoiceData>  $choices
     * @return list<string>
     */
    private static function labelsOf(array $choices): array
    {
        return array_map(static fn (ReaderChoiceData $choice): string => $choice->action->label, $choices);
    }

    /**
     * The agent of the actor.
     */
    private function agentOf(string $actorId): AgentContract
    {
        return $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($actorId))->sole();
    }

    /**
     * @param  string  $actorId
     * @return list<ReaderChoiceData>
     */
    private function choicesOf(string $actorId): array
    {
        return $this->app->make(AgentCompactionSetting::class)->settingOf($this->agentOf($actorId))->get()->choices;
    }
}

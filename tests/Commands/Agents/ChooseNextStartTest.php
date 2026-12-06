<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ChooseNextStart\ChooseNextStartCommand;
use App\Agents\Dtos\ChosenAccount;
use App\Agents\Models\AgentStartChoice;
use App\Drivers\DriverKey;
use App\Resolvers\Agents\AgentStartChoiceResolver;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner's choice for an agent's next start is kept for it, the first one made and each later one in its place.
 */
#[TestsCommand(ChooseNextStartCommand::class)]
final class ChooseNextStartTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FIRST_ACCOUNT = '01m8gv00000000000000000001';

    private const string LATER_ACCOUNT = '01m8gv00000000000000000002';

    public function test_the_first_choice_is_kept_and_a_later_one_replaces_it(): void
    {
        $agentId = $this->journal->owner()->idleAgent('Main', 'agent')->agentCalled('Main')->id;

        $this->journal->asOwner(
            new ChooseNextStartCommand($agentId, DriverKey::fromString('claude-code-headless'), model: 'opus', account: new ChosenAccount(self::FIRST_ACCOUNT, 1)),
        );
        $first = AgentStartChoiceResolver::for($agentId)->optional()->resolve()->getOrElse(null);
        $this->journal->asOwner(
            new ChooseNextStartCommand($agentId, DriverKey::fromString('codex-headless'), model: 'gpt-6-luna', account: new ChosenAccount(self::LATER_ACCOUNT, 2)),
        );
        $later = AgentStartChoiceResolver::for($agentId)->optional()->resolve()->getOrElse(null);

        $this->journal->assertResult(
            [
                ['claude-code-headless', 'opus', self::FIRST_ACCOUNT],
                ['codex-headless', 'gpt-6-luna', self::LATER_ACCOUNT],
                1,
            ],
            [
                [$first?->driver->key, $first?->model, $first?->account_id],
                [$later?->driver->key, $later?->model, $later?->account_id],
                AgentStartChoice::query()->count(),
            ],
        );
    }

    public function test_a_later_choice_keeps_the_effort_the_agent_was_given(): void
    {
        $agentId = $this->journal->owner()->idleAgent('Main', 'agent')
            ->withAgent('Main', fn (TestAgent $main) => $main
                ->keepStartChoice('codex-headless', 'gpt-6-luna', 'medium'))
            ->agentCalled('Main')->id;
        $switch = new ChooseNextStartCommand(
            $agentId,
            DriverKey::fromString('claude-code-headless'),
            model: 'opus',
            account: new ChosenAccount(self::FIRST_ACCOUNT, 1),
        );

        $this->journal->asOwner($switch);

        $this->journal->assertResult(
            'medium',
            AgentStartChoiceResolver::for($agentId)->optional()->resolve()->getOrElse(null)?->effort,
        );
    }
}

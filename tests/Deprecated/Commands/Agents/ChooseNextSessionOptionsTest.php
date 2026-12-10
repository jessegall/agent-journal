<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\ChooseNextSessionOptions\ChooseNextSessionOptionsCommand;
use App\Agents\Dtos\SelectedAccount;
use App\Agents\Models\AgentStartChoice;
use App\Drivers\DriverKey;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Agents\TestAgent;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner's choice for an agent's next start is kept for it, the first one made and each later one in its place.
 */
#[TestsCommand(ChooseNextSessionOptionsCommand::class)]
final class ChooseNextSessionOptionsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FIRST_ACCOUNT = '01m8gv00000000000000000001';

    private const string LATER_ACCOUNT = '01m8gv00000000000000000002';

    public function test_the_first_choice_is_kept_and_a_later_one_replaces_it(): void
    {
        $agentId = $this->journal->owner()->idleAgent('Main', 'agent')->agentCalled('Main')->id;

        $this->journal->asOwner(
            new ChooseNextSessionOptionsCommand($agentId, DriverKey::fromString('claude-code-headless'), model: 'opus', account: new SelectedAccount(self::FIRST_ACCOUNT, 1)),
        );
        $first = AgentResolver::one($agentId)->resolve()->startChoice;
        $this->journal->asOwner(
            new ChooseNextSessionOptionsCommand($agentId, DriverKey::fromString('codex-headless'), model: 'gpt-6-luna', account: new SelectedAccount(self::LATER_ACCOUNT, 2)),
        );
        $later = AgentResolver::one($agentId)->resolve()->startChoice;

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
        $switch = new ChooseNextSessionOptionsCommand(
            $agentId,
            DriverKey::fromString('claude-code-headless'),
            model: 'opus',
            account: new SelectedAccount(self::FIRST_ACCOUNT, 1),
        );

        $this->journal->asOwner($switch);

        $actual = AgentResolver::one($agentId)->resolve()->startChoice?->effort;
        $this->journal->assertResult(
            'medium',
            $actual,
        );
    }
}

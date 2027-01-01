<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\ClaudeArgumentBuilder;
use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Exceptions\SessionNotResumed;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Drivers\CountedDelivery;
use Tests\Drivers\EventRecorder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(StreamJsonDriver::class)]
final class StreamJsonDriverTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SESSION = '00000000-0000-4000-8000-000000000001';

    public function test_two_turns_are_replied_and_a_third_is_stopped(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json.jsonl'));
        $events = new EventRecorder();
        $driver = new StreamJsonDriver($launcher);

        $run = $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                self::SESSION,
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());
        $run->send('Reply with exactly the word: banana', PromptDelivery::unfollowed());
        $run->send('Count slowly from 1 to 200, one number per line.', PromptDelivery::unfollowed());

        $run->stop();
        $run->stop();

        $this->assertSame(['apple', 'apple', 'banana', 'banana'], array_slice($events->texts, 0, 4));

        $this->assertSame([
            DriverOutputType::TurnCompleted,
            DriverOutputType::TurnCompleted,
            DriverOutputType::TurnFailed,
        ], $events->turnEnds);

        $this->assertSame([19750, 19792, 0], $events->tokens);
        $this->assertSame([DriverTextType::Reply, 'apple'], $events->written[0]);
    }

    public function test_the_subscription_of_the_account_its_limits_and_the_context_are_passed_on(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json.jsonl'));
        $events = new EventRecorder();

        $run = new StreamJsonDriver($launcher)->start(
            new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Haiku, '/work', self::SESSION),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $limit = $events->usageLimits[0][0];

        $this->assertSame(1_000_000, $events->contextUsages[0]->window);
        $this->assertGreaterThan(15_000, $events->contextUsages[0]->tokens);
        $this->assertCount(1, $events->contextUsages);
        $this->assertSame(['Max'], $events->subscriptions);
        $this->assertSame(['claude-haiku-5-5'], array_values(array_unique($events->models)));

        $this->assertSame([10080, 76, 1797109200], [
            $limit->windowMinutes,
            $limit->usedPercent,
            $limit->resetsAt->getTimestamp(),
        ]);
    }

    public function test_each_prompt_is_taken_once_after_it_was_written(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json.jsonl'));
        $counted = new CountedDelivery();

        $run = new StreamJsonDriver($launcher)->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                self::SESSION,
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            new EventRecorder(),
        );

        $run->send('Reply with exactly the word: apple', $counted->delivery());
        $run->send('Reply with exactly the word: banana', $counted->delivery());

        $this->assertSame(['begin', 'taken', 'begin', 'taken'], $counted->moments);
    }

    public function test_a_turn_ends_on_its_result_and_not_on_that_of_a_command_that_ended_in_the_background(): void
    {
        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-finished-task.jsonl'),
        );

        $events = new EventRecorder();
        $driver = new StreamJsonDriver($launcher);

        $run = $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: new Some(self::SESSION),
            ),
            $events,
        );

        $run->send('Answer with the word banana.', PromptDelivery::unfollowed());

        $this->assertSame(['banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted], $events->turnEnds);
    }

    public function test_a_session_whose_conversation_is_gone_is_refused_before_the_prompt(): void
    {
        $launcher = RecordedDriver::fromFile(
            base_path('tests/Recordings/Drivers/claude-stream-json-missing-session.jsonl'),
        );

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            'unused',
            effort: new Some(Effort::Low),
            resumedSessionId: new Some('0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b'),
        );

        try {
            new StreamJsonDriver($launcher)->start($start, new EventRecorder());

            $this->fail('The conversation was taken up.');
        } catch (SessionNotResumed $refusal) {
            $this->assertStringContainsString('No conversation found', $refusal->driverWords()->get());
        }
    }

    public function test_a_resumed_session_starts_with_resume(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json.jsonl'));
        $driver = new StreamJsonDriver($launcher);

        $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                self::SESSION,
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            new EventRecorder(),
        );

        $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: new Some(self::SESSION),
            ),
            new EventRecorder(),
        );

        $this->assertSame(['--resume', self::SESSION], array_slice($launcher->starts[1]->arguments, -3, 2));
    }

    public function test_an_agent_whose_folder_is_on_another_machine_gets_no_tools_for_files_and_commands(): void
    {
        $start = new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Haiku, '/work', self::SESSION, hasDriverTools: false);

        $arguments = ClaudeArgumentBuilder::opening($start, self::SESSION);
        $given = (string) array_find($arguments, str_starts_with(?, '--tools='));
        $tools = explode(',', substr($given, strlen('--tools=')));

        $this->assertSame([], array_intersect(['Bash', 'Edit', 'Write'], $tools));
        $this->assertContains('Read', $tools);
    }

    public function test_an_agent_kept_from_the_web_starts_without_the_tools_that_open_pages(): void
    {
        $start = new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Haiku, '/work', self::SESSION, hasWebTools: false);

        $this->assertContains('--disallowedTools=WebFetch,WebSearch', ClaudeArgumentBuilder::opening($start, self::SESSION));
        $this->assertContains('--disallowedTools=WebFetch,WebSearch', ClaudeArgumentBuilder::resuming($start, self::SESSION));
    }

    public function test_an_effort_is_passed_to_claude(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort.jsonl'));
        $driver = new StreamJsonDriver($launcher);

        $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                self::SESSION,
                accountId: None::create(),
                effort: new Some(Effort::High),
                resumedSessionId: None::create(),
            ),
            new EventRecorder(),
        );

        $arguments = $launcher->starts[0]->arguments;
        $effortAt = array_search('--effort', $arguments, true);

        $this->assertSame('high', $arguments[$effortAt + 1]);
    }

    public function test_published_instructions_leave_the_project_instruction_files_unread(): void
    {
        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            self::SESSION,
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: None::create(),
        );

        $projectSources = ClaudeArgumentBuilder::opening($start, self::SESSION);

        $published = ClaudeArgumentBuilder::opening(
            $start->withInstructions('/srv/journal/instructions/01jactor'),
            self::SESSION,
        );

        $this->assertSame('project', $projectSources[array_search('--setting-sources', $projectSources, true) + 1]);
        $this->assertSame('user', $published[array_search('--setting-sources', $published, true) + 1]);
    }

    public function test_its_agent_moves_to_the_journals_own_driver_of_any_account(): void
    {
        $this->actor();

        $machine = Account::query()->findOrFail($this->accountId());
        $held = Account::query()->findOrFail($this->codexAccount('Work'));

        $this->assertSame($machine->provider->agentDriver(), StreamJsonDriver::driverOn($machine->asResource())->get());
        $this->assertSame($held->provider->agentDriver(), StreamJsonDriver::driverOn($held->asResource())->get());
    }

    public function test_its_agent_works_in_its_container(): void
    {
        $this->assertTrue(StreamJsonDriver::worksInAgentContainer());
    }

    public function test_claude_compacts_at_the_percent_the_start_names(): void
    {
        foreach ([
            0 => [],
            500_000 => ['500000'],
        ] as $window => $given) {
            $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/claude-stream-json-effort.jsonl'));

            $start = new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Haiku,
                '/work',
                self::SESSION,
                effort: new Some(Effort::High),
                compactWindow: $window,
            );

            new StreamJsonDriver($launcher)->start($start, new EventRecorder());

            $environment = $launcher->starts[0]->environment;

            $this->assertSame($given, [...$environment->valueOf('CLAUDE_CODE_AUTO_COMPACT_WINDOW')]);
        }
    }
}

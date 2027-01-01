<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\AppServerRequest;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Exceptions\SessionNotResumed;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\TurnCollector;
use Closure;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\CountedDelivery;
use Tests\Drivers\EventRecorder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Dto\RecordedLine;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(AppServerDriver::class)]
final class AppServerDriverTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string THREAD = '00000000-0000-4000-8000-000000000002';

    public function test_each_prompt_is_taken_once_after_it_was_written(): void
    {
        $counted = new CountedDelivery();

        $run = new AppServerDriver($this->recordedCodex())->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                'fake-cwd',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            new EventRecorder(),
        );

        $run->send('Reply with exactly the word: apple', $counted->delivery());

        $this->assertSame(['begin', 'taken'], $counted->moments);
    }

    public function test_a_thread_whose_conversation_is_gone_is_refused_before_the_prompt(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-app-server-missing-thread.jsonl'));

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
            'fake-cwd',
            'unused',
            resumedSessionId: new Some('0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b'),
        );

        try {
            new AppServerDriver($launcher)->start($start, new EventRecorder());

            $this->fail('The conversation was taken up.');
        } catch (SessionNotResumed $refusal) {
            $this->assertStringContainsString('no rollout found', $refusal->driverWords()->get());
        }
    }

    public function test_a_turn_the_driver_refuses_fails_and_its_prompt_is_not_taken(): void
    {
        $counted = new CountedDelivery();
        $events = new EventRecorder();
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-app-server-refused-turn.jsonl'));

        $run = new AppServerDriver($launcher)->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                'fake-cwd',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            $events,
        );

        $run->send('Reply with exactly the word: apple', $counted->delivery());

        $this->assertSame(['begin', 'refused'], $counted->moments);
        $this->assertSame([DriverOutputType::TurnFailed], $events->turnEnds);
    }

    public function test_a_turn_that_failed_says_why_and_never_gives_its_last_words_as_the_reason(): void
    {
        $events = new EventRecorder();

        $run = new AppServerDriver(FailedTurnRecording::endingWith('You are out of usage.'))->start(
            new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Luna, 'fake-cwd', 'unused'),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertSame([DriverOutputType::TurnFailed], $events->turnEnds);
        $this->assertSame('You are out of usage.', array_last($events->texts));
    }

    #[TestWith(['workspace routing discovery unauthorized (401)'])]
    #[TestWith(['unexpected status 401 Unauthorized: the token was not accepted'])]
    #[TestWith(['Your authentication token has expired. Please log out and sign in again.'])]
    #[TestWith(['Your access token could not be refreshed because your refresh token was already used.'])]
    public function test_a_turn_that_fails_as_the_sign_in_is_refused_ends_as_that(string $answer): void
    {
        $events = new EventRecorder();

        $run = new AppServerDriver(FailedTurnRecording::endingWith($answer))->start(
            new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Luna, 'fake-cwd', 'unused'),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertSame([DriverOutputType::SignInRefused], $events->turnEnds);
    }

    public function test_the_subscription_of_the_account_its_limits_and_the_context_are_passed_on(): void
    {
        $events = new EventRecorder();

        $run = new AppServerDriver($this->recordedCodex())->start(
            new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Luna, 'fake-cwd', 'unused'),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $limit = $events->usageLimits[0][0];

        $this->assertContains(5, array_map(static fn (ContextUsage $usage): int => $usage->percent(), $events->contextUsages));

        $this->assertSame('fake-planType', $events->subscriptions[0]);
        $this->assertSame('gpt-6-luna', $events->models[0]);

        $this->assertSame([10080, 69, 1797124613], [
            $limit->windowMinutes,
            $limit->usedPercent,
            $limit->resetsAt->getTimestamp(),
        ]);
    }

    public function test_two_turns_are_replied_and_a_third_is_stopped(): void
    {
        $events = new EventRecorder();
        $driver = new AppServerDriver($this->recordedCodex());

        $run = $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                'fake-cwd',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());
        $run->send('Reply with exactly the word: banana', PromptDelivery::unfollowed());

        $run->send(
            'Count slowly from 1 to 200, one number per line, with no other words.',
            PromptDelivery::unfollowed(),
        );

        $run->stop();
        $run->stop();

        $this->assertSame(['apple', 'apple', 'banana', 'banana'], array_slice($events->texts, 0, 4));

        $this->assertSame([
            DriverOutputType::TurnCompleted,
            DriverOutputType::TurnCompleted,
            DriverOutputType::TurnFailed,
        ], $events->turnEnds);

        $this->assertSame([14021, 14039], $events->tokens);
    }

    public function test_what_a_native_agent_writes_and_its_end_are_not_those_of_the_agent(): void
    {
        $lines = File::lines(base_path('tests/Recordings/Drivers/codex-app-server.jsonl'))->filter()->values()->collect();
        $isOf = static fn (string $method): Closure => static fn (string $line): bool => str_contains($line, $method);

        $answer = $lines->first(static fn (string $line): bool => str_contains($line, 'item/completed')
            && str_contains($line, 'agentMessage'));

        $ofSubagent = $lines->filter($isOf('turn/completed'))->take(1)->prepend($answer)
            ->map(static fn (string $line): string => str_replace([self::THREAD, 'apple'], ['subagent', 'one'], $line));

        $lines->splice($lines->search($answer), 0, $ofSubagent->all());

        $path = storage_path('framework/testing/codex-subagent-'.uniqid());

        File::put($path, $lines->implode("\n"));

        $this->beforeApplicationDestroyed(static fn () => File::delete($path));

        $events = new EventRecorder();

        $run = new AppServerDriver(RecordedDriver::fromFile($path))->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                'fake-cwd',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertSame(['apple', 'apple'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted], $events->turnEnds);
    }

    public function test_a_resumed_thread_returns_from_its_history(): void
    {
        $launcher = $this->recordedCodex();
        $driver = new AppServerDriver($launcher);

        $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                'fake-cwd',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            new EventRecorder(),
        );

        $events = new EventRecorder();

        $run = $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                'fake-cwd',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: new Some(self::THREAD),
            ),
            $events,
        );

        $run->send(
            'Which fruit word did you reply with first? Reply with that one word only.',
            PromptDelivery::unfollowed(),
        );

        $this->assertSame(['app-server', '--stdio'], $launcher->starts[1]->arguments);
        $this->assertSame(['apple', 'apple'], $events->texts);
    }

    public function test_a_resumed_thread_goes_on_in_the_folder_and_on_the_model_its_agent_has_now(): void
    {
        $start = new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Luna, '/projects/current', 'unused');
        $request = AppServerRequest::resumeThread(self::THREAD, $start);

        $this->assertSame('thread/resume', $request['method']);
        $this->assertSame(self::THREAD, $request['params']['threadId']);
        $this->assertSame('/projects/current', $request['params']['cwd']);
        $this->assertSame(Model::Luna->key(), $request['params']['model']);
    }

    public function test_a_thought_that_comes_in_one_burst_is_passed_on_whole_before_the_reply_starts(): void
    {
        $this->freezeTime();

        $burst = [
            [
                'method' => 'item/reasoning/summaryPartAdded',
                'params' => ['summaryIndex' => 0],
            ],
            [
                'method' => 'item/reasoning/summaryTextDelta',
                'params' => ['delta' => '**Plan'],
            ],
            [
                'method' => 'item/reasoning/summaryTextDelta',
                'params' => ['delta' => 'ning the count'],
            ],
        ];

        $this->assertSame("\n\n**Planning the count", $this->thoughtPassedOnFrom($burst, []));
    }

    public function test_a_thought_whose_words_come_only_with_its_end_is_passed_on_and_an_empty_one_is_not(): void
    {
        $this->freezeTime();

        $this->assertSame("One.\n\nTwo.", $this->thoughtPassedOnFrom([], ['One.', 'Two.']));
        $this->assertSame('', $this->thoughtPassedOnFrom([], []));
    }

    /**
     * The words of the thought a chat gets when the recorded turn that reasons sends these messages while it does, and
     * this summary at its end.
     *
     * @param  list<array<string, mixed>>  $messages
     * @param  list<string>  $summary
     * @return string
     */
    private function thoughtPassedOnFrom(array $messages, array $summary): string
    {
        $receiver = new class implements TurnTextReceiver
        {
            public string $thought = '';

            #[Override]
            public function receive(RunOrigin $origin, TurnTextPiece $piece): void
            {
                if ($piece->type->is(DriverTextType::Thinking)) {
                    $this->thought .= $piece->words;
                }
            }

            #[Override]
            public function forget(RunOrigin $origin, Option $openSince = new None()): void {}

            #[Override]
            public function withdraw(RunOrigin $origin): void {}
        };

        $collector = new TurnCollector();

        $prompts = [
            'Reply with exactly the word: apple',
            'Reply with exactly the word: banana',
            'Count slowly from 1 to 200, one number per line, with no other words.',
        ];

        $collector->openRun(new RunOrigin('run', 'actor', 'inbox:chat'), [$receiver]);

        $launcher = new RecordedDriver(self::reasoningWith($messages, $summary));
        $start = new DriverStartOptions('01JACTORAAAAAAAAAAAAAAAAAA', Model::Luna, 'fake-cwd', 'unused');
        $run = new AppServerDriver($launcher)->start($start, $collector);

        foreach ($prompts as $prompt) {
            $run->send($prompt, PromptDelivery::unfollowed());
        }

        return $receiver->thought;
    }

    /**
     * The recording, whose turn that reasons gets these messages while it does, and this summary at its end.
     *
     * @param  list<array<string, mixed>>  $messages
     * @param  list<string>  $summary
     * @return list<RecordedLine>
     */
    private static function reasoningWith(array $messages, array $summary): array
    {
        $lines = [];

        foreach (File::lines(base_path('tests/Recordings/Drivers/codex-app-server.jsonl'))->filter() as $text) {
            $entry = json_decode($text, true);
            $message = json_decode($entry['line'], true);

            if (data_get($message, 'method') === 'item/completed' && data_get($message, 'params.item.type') === 'reasoning') {
                $message['params']['item']['summary'] = $summary;

                foreach ([...$messages, $message] as $line) {
                    $lines[] = RecordedLine::ofJson(json_encode([
                        ...$entry,
                        'line' => json_encode($line),
                    ]));
                }

                continue;
            }

            $lines[] = RecordedLine::ofJson($text);
        }

        return $lines;
    }

    /**
     * @return RecordedDriver
     */
    private function recordedCodex(): RecordedDriver
    {
        return RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-app-server.jsonl'));
    }

    public function test_the_thread_opens_with_the_effort_and_another_effort_or_model_starts_the_driver_anew(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-app-server-effort.jsonl'));

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
            'fake-cwd',
            'unused',
            accountId: None::create(),
            effort: new Some(Effort::High),
            resumedSessionId: None::create(),
        );

        new AppServerDriver($launcher)->start($start, new EventRecorder());

        $lasting = $launcher->starts[0]->lastingArguments->get();

        $this->assertSame('high', AppServerRequest::startThread($start)['params']['config']['model_reasoning_effort']);
        $this->assertStringContainsString('model_reasoning_effort = "high"', implode(' ', $lasting));
        $this->assertContains(Model::Luna->key(), $lasting);
    }

    public function test_its_agent_moves_to_the_journals_own_driver_of_any_account(): void
    {
        $this->actor();

        $machine = Account::query()->findOrFail($this->accountId());
        $held = Account::query()->findOrFail($this->codexAccount('Work'));

        $this->assertSame($machine->provider->agentDriver(), AppServerDriver::driverOn($machine->asResource())->get());
        $this->assertSame(AppServerDriver::class, AppServerDriver::driverOn($held->asResource())->get());
    }

    public function test_its_agent_works_in_its_container(): void
    {
        $this->assertTrue(AppServerDriver::worksInAgentContainer());
    }

    public function test_codex_compacts_after_the_window_chosen_and_starts_unsized_without_one(): void
    {
        $launcher = $this->recordedCodex();
        $events = new EventRecorder();
        $driver = new AppServerDriver($launcher);
        $actorId = '01JACTORAAAAAAAAAAAAAAAAAA';

        $driver
            ->start(new DriverStartOptions($actorId, Model::Luna, 'fake-cwd', 'unused'), $events)
            ->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $window = $events->contextUsages[0]->window;

        $sized = new DriverStartOptions(
            $actorId,
            Model::Luna,
            'fake-cwd',
            'unused',
            compactWindow: 120_000,
        );

        $this->assertGreaterThan(100_000, $window);
        $this->assertStringNotContainsString('compact', implode(' ', $launcher->starts[0]->lastingArguments->get()));

        $settings = AppServerRequest::resumeThread(self::THREAD, $sized)['params']['config'];

        $this->assertSame(120_000, $settings['model_auto_compact_token_limit']);
    }
}

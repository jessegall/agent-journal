<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\Effort;
use App\Drivers\Codex\ExecDriver;
use App\Drivers\Codex\HookProtocol;
use App\Drivers\Codex\Model;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDriver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Drivers\EventRecorder;

#[Tests(ExecDriver::class)]
final class ExecDriverTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_first_prompt_opens_a_thread_and_the_next_resumes_it(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-exec.jsonl'));
        $events = new EventRecorder();
        $driver = new ExecDriver($launcher);

        $run = $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                '/work',
                'unused',
                accountId: None::create(),
                effort: None::create(),
                resumedSessionId: None::create(),
            ),
            $events,
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());
        $run->send('Now reply with exactly the word: banana', PromptDelivery::unfollowed());

        $run->stop();
        $run->stop();

        $this->assertSame(['apple', 'apple', 'banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted, DriverOutputType::TurnCompleted], $events->turnEnds);
        $this->assertSame([13624, 27268], $events->tokens);
        $this->assertSame('resume', $launcher->starts[1]->arguments[1]);
        $this->assertNotSame('', $run->sessionId());
    }

    public function test_an_effort_is_passed_to_codex_as_its_reasoning_effort(): void
    {
        $launcher = RecordedDriver::fromFile(base_path('tests/Recordings/Drivers/codex-exec-effort.jsonl'));
        $driver = new ExecDriver($launcher);

        $run = $driver->start(
            new DriverStartOptions(
                '01JACTORAAAAAAAAAAAAAAAAAA',
                Model::Luna,
                '/work',
                'unused',
                accountId: None::create(),
                effort: new Some(Effort::High),
                resumedSessionId: None::create(),
            ),
            new EventRecorder(),
        );

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $run->stop();

        $this->assertContains('model_reasoning_effort="high"', $launcher->starts[0]->arguments);
    }

    public function test_published_instructions_leave_the_project_instruction_files_unread(): void
    {
        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Luna,
            '/work',
            'unused',
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: None::create(),
        );

        $this->assertSame([], HookProtocol::instructionArguments($start));

        $haystack = HookProtocol::instructionArguments($start->withInstructions('/srv/journal/instructions/01jactor'));

        $this->assertContains(
            'project_doc_max_bytes=0',
            $haystack,
        );
    }

    public function test_its_agent_moves_to_the_journals_own_driver_of_any_account(): void
    {
        $this->actor();

        $machine = Account::query()->findOrFail($this->accountId());
        $held = Account::query()->findOrFail($this->codexAccount('Work'));

        $this->assertSame($machine->provider->agentDriver(), ExecDriver::driverOn($machine->asResource())->get());
        $this->assertSame(AppServerDriver::class, ExecDriver::driverOn($held->asResource())->get());
    }

    public function test_its_agent_works_in_its_container(): void
    {
        $this->assertTrue(ExecDriver::worksInAgentContainer());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Exceptions\PromptRefused;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\DriverExit;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\DriverExitReason;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedProgram;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Drivers\EventRecorder;

#[Tests(TerminalDriver::class)]
final class TerminalDriverTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The session.
     */
    private const string SESSION = '00000000-0000-4000-8000-000000000001';

    /**
     * The token.
     */
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_the_first_prompt_is_the_last_argument_and_the_next_is_typed_while_idle(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-terminal.jsonl'));
        $events = new EventRecorder();
        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());
        $run->send('Now reply with exactly the word: banana', PromptDelivery::unfollowed());

        $run->stop();
        $run->stop();

        $this->assertCount(1, $launcher->starts);
        $this->assertSame(['apple', 'apple', 'banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted, DriverOutputType::TurnCompleted], $events->turnEnds);
        $this->assertSame([DriverExitReason::Stopped], $events->exits);
        $this->assertSame(self::SESSION, $run->sessionId());
    }

    public function test_a_waiting_message_is_typed_as_a_prompt_by_default_and_the_stop_hook_is_the_last_way(): void
    {
        $deliveryMethods = TerminalDriver::deliveryMethods();

        $this->assertSame(DeliveryMethod::Typing, $deliveryMethods[0]);
        $this->assertSame(DeliveryMethod::BackgroundHook, end($deliveryMethods));
    }

    public function test_a_stop_the_journal_refused_does_not_end_the_turn(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-terminal.jsonl'));

        $launcher->hookLog->refuseStop(1, 'Later.');

        $events = new EventRecorder();

        new TerminalDriver($launcher, $launcher->hookLog)
            ->start($this->newStart(), $events)
            ->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertSame(['banana', 'banana'], $events->texts);
        $this->assertSame([DriverOutputType::TurnCompleted], $events->turnEnds);
    }

    public function test_a_prompt_sent_while_the_program_is_busy_is_refused(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-terminal.jsonl'));
        $refusals = [];

        $events = new class($refusals) implements DriverListener
        {
            public RunningDriver|null $run = null;

            /**
             * @param  list<string>  $refusals
             */
            public function __construct(public array &$refusals) {}

            #[Override]
            public function addTokens(int $tokens): void {}

            #[Override]
            public function output(DriverOutput $output): void
            {
                try {
                    $this->run?->send('Another prompt', PromptDelivery::unfollowed());
                } catch (PromptRefused $refused) {
                    $this->refusals[] = $refused::class;
                }

                $this->run = null;
            }

            #[Override]
            public function hook(): HookResponse
            {
                return HookResponse::neutral();
            }

            #[Override]
            public function ended(DriverExit $exit): void {}
        };

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $events->run = $run;

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertSame([PromptRefused::class], $refusals);
    }

    public function test_a_resumed_conversation_names_its_session_and_ends_its_turn_on_the_stop_hook(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-terminal-resumed.jsonl'));
        $events = new EventRecorder();

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            'unused',
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: new Some(self::SESSION),
        );

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($start, $events);

        $run->send('Reply with exactly the word: cherry', PromptDelivery::unfollowed());

        $this->assertSame(['cherry', 'cherry'], $events->texts);
        $this->assertSame(self::SESSION, $run->sessionId());
    }

    public function test_a_program_that_exits_before_its_stop_hook_fails_the_turn(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-terminal-exited.jsonl'));
        $events = new EventRecorder();
        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($this->newStart(), $events);

        $run->send('/exit', PromptDelivery::unfollowed());

        $this->assertSame([DriverOutputType::TurnFailed], $events->turnEnds);
        $this->assertTrue($launcher->terminals[0]->isClosed);
    }

    public function test_its_status_line_keeps_the_percent_and_window_claude_reports_for_the_relay(): void
    {
        $folder = sys_get_temp_dir().'/context-'.Str::random(8);
        $input = '{"session_id":"session-1","context_window":{"used_percentage":42.5,"context_window_size":400000}}';
        $script = base_path('app/Drivers/Claude/resources/status-line.sh');

        Process::env(['JOURNAL_CONTEXT_FOLDER' => $folder])->input($input)->run(['sh', $script])->throw();

        $this->assertSame(['percent' => 42.5, 'window' => 400_000], File::json("{$folder}/session-1.json"));
    }

    public function test_its_context_reader_reports_the_tokens_in_use(): void
    {
        $transcript = '[{"type":"assistant","message":{"usage":{"input_tokens":10,"cache_read_input_tokens":90}}}]';
        $reader = base_path('app/Drivers/Claude/resources/context-usage.jq');

        $usage = Process::input($transcript)->run(['jq', '-c', '-f', $reader])->throw()->output();

        $this->assertSame('100', trim($usage));
    }

    public function test_its_image_trusts_the_folder_the_program_works_in(): void
    {
        $home = $this->emptyHome();

        $this->trustFolder($home, '/projects/a "quoted" folder');
        $this->trustFolder($home, '/projects/a "quoted" folder');

        $settings = File::json("{$home}/.claude.json");

        $trust = [
            'hasTrustDialogAccepted' => true,
            'hasCompletedProjectOnboarding' => true,
        ];

        $this->assertSame(['/projects/a "quoted" folder' => $trust], $settings['projects']);
    }

    /**
     * A start for a new conversation whose hook calls arrive under the test token.
     */
    private function newStart(): DriverStartOptions
    {
        return new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            self::SESSION,
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: None::create(),
            resumedSessionId: None::create(),
        );
    }

    /**
     * A home folder of its own for the image's trust script, with the program's settings folder in it.
     */
    private function emptyHome(): string
    {
        $home = sys_get_temp_dir().'/trust-'.Str::random(8);

        File::ensureDirectoryExists("{$home}/.claude");

        return $home;
    }

    /**
     * Runs the image's trust script on the folder, as the provider does before the program starts.
     */
    private function trustFolder(string $home, string $folder): void
    {
        $script = base_path('app/Drivers/Claude/resources/trust-folder.sh');

        Process::env(['HOME' => $home])->run(['bash', $script, $folder])->throw();
    }

    public function test_an_effort_is_passed_to_claude(): void
    {
        $launcher = RecordedProgram::fromFile(base_path('tests/Recordings/Drivers/claude-terminal-effort.jsonl'));

        $start = new DriverStartOptions(
            '01JACTORAAAAAAAAAAAAAAAAAA',
            Model::Haiku,
            '/work',
            self::SESSION,
            new EnvironmentVariableBag()->with('JOURNAL_TOKEN', self::TOKEN),
            accountId: None::create(),
            effort: new Some(Effort::High),
            resumedSessionId: None::create(),
        );

        $run = new TerminalDriver($launcher, $launcher->hookLog)->start($start, new EventRecorder());

        $run->send('Reply with exactly the word: apple', PromptDelivery::unfollowed());

        $this->assertContains('--effort', $launcher->starts[0]->arguments);
    }

    public function test_the_program_on_the_machine_signs_in_with_its_own_login_only(): void
    {
        $this->assertFalse(TerminalDriver::signsInWithHeldAccounts());
    }

    public function test_its_agent_stays_in_a_terminal_on_the_machines_login_and_never_moves_to_another(): void
    {
        $this->actor();

        $machine = Account::query()->findOrFail($this->accountId());
        $held = Account::query()->findOrFail($this->codexAccount('Work'));

        $this->assertSame($machine->provider->terminalDriver(), TerminalDriver::driverOn($machine)->get());
        $this->assertTrue(TerminalDriver::driverOn($held)->isEmpty());
    }

    public function test_its_agent_on_the_users_machine_works_outside_any_container(): void
    {
        $this->assertFalse(TerminalDriver::worksInAgentContainer());
    }
}

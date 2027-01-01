<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\DisposableAgent;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\DisposableAgents\DisposableUsageRecorder;
use App\Engine\Drivers\Exceptions\DisposableAgentRefused;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(DisposableAgent::class)]
final class DisposableAgentTest extends AgentContainerTestCase
{
    use LeavesTemporaryFolders;
    use SeedsAccounts;

    /**
     * The prompt the tests ask.
     */
    private const string PROMPT = 'Give this chat a name: the export of invoices crashes when a row is empty';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.accounts.root' => storage_path('framework/testing/accounts-'.uniqid())]);

        $this->actor();
    }

    public function test_the_prompt_of_a_reply_that_was_cut_off_goes_after_an_hour(): void
    {
        $shared = storage_path('framework/testing/disposable');

        config(['journal.accounts.driver_stdio_root' => $shared]);

        $this->assertLeftFoldersGo($shared, 3_600, 'journal-disposable-');
    }

    public function test_it_gives_the_reply_in_the_class_that_was_asked_for(): void
    {
        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->docker->output = $this->recorded('claude-disposable.json');

        $reply = $this->ask()->get();

        $this->assertStringContainsString($reply->name, $this->docker->output);
    }

    public function test_its_driver_gets_the_prompt_the_login_and_nothing_else(): void
    {
        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->ask();

        $start = $this->docker->startedContainers[0];
        $targets = array_map(static fn (Mount $mount): string => $mount->target, $start->mounts);

        $this->assertSame([
            Mount::PROMPT_FOLDER,
            '/etc/claude-code',
            new ClaudeAccountProvider()->signIn()->loginFilePathInContainer(),
        ], $targets);

        $this->assertSame([], $start->environment->entries());
        $this->assertSame([], $start->hosts);
        $this->assertSame([ContainerStart::PURPOSE_LABEL => ContainerPurpose::Driver->value], $start->labels);
        $this->assertSame('haiku', $this->valueAfter('--model', $start));
        $this->assertSame('low', $this->valueAfter('--effort', $start));
        $this->assertContains('--tools=', $start->command);
        $this->assertContains('--setting-sources=', $start->command);
        $this->assertContains('--strict-mcp-config', $start->command);
        $this->assertContains('--disable-slash-commands', $start->command);
        $this->assertContains('--no-session-persistence', $start->command);
        $this->assertJsonStringEqualsJsonString(json_encode(NamedReply::schema()), $this->valueAfter('--json-schema', $start));
        $this->assertSame(__('core.prompts.disposable_agent'), $this->valueAfter('--system-prompt', $start));
        $this->assertDirectoryDoesNotExist($start->mounts[0]->source->get());
    }

    public function test_codex_gets_a_copy_of_its_sign_in_without_the_renewal_key_and_the_saved_one_stays(): void
    {
        $lent = [];

        $this->docker = new SeenDocker(new Some(static function (ContainerStart $start) use (&$lent): void {
            $folder = $start->mounts[0]->source->get();
            $lent = [File::get("{$folder}/sign-in.json"), File::get("{$folder}/sign-in-at")];
        }));

        $this->app->instance(DockerService::class, $this->docker);

        $accountId = $this->heldAccount(new CodexAccountProvider(), 'Main');
        $logins = $this->app->make(LoginFileWriter::class);
        $login = '{"tokens":{"access_token":"made-up-access","refresh_token":"made-up-renewal"}}';

        $logins->write($accountId, new CodexAccountProvider(), $login);

        $this->docker->output = $this->recorded('codex-disposable.jsonl');

        $this->ask();

        $start = $this->docker->startedContainers[0];
        $saved = $logins->loginPathOf($accountId, new CodexAccountProvider());
        $sources = array_map(static fn (Mount $mount): string => $mount->source->getOrElse(''), $start->mounts);

        $this->assertSame('', json_decode($lent[0], true)['tokens']['refresh_token']);
        $this->assertSame('/home/agent/.codex/auth.json', $lent[1]);
        $this->assertNotContains($saved, $sources);
        $this->assertArrayHasKey('/run/journal-sign-in', $start->scratchFolders);
        $lending = ['sh', Mount::PROMPT_FOLDER.'/journal-provider-sign-in.sh', Mount::PROMPT_FOLDER];

        $this->assertSame($lending, array_slice($start->command, 0, 3));
        $this->assertSame($login, File::get($saved));
    }

    public function test_an_account_whose_saved_sign_in_is_damaged_is_not_asked(): void
    {
        $accountId = $this->heldAccount(new CodexAccountProvider(), 'Main');

        $this->app->make(LoginFileWriter::class)->write($accountId, new CodexAccountProvider(), '{"tokens":');

        $this->assertRefused();
        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_the_account_the_model_and_the_effort_of_the_settings_are_used(): void
    {
        $preferred = $this->heldAccount(new CodexAccountProvider(), 'Main');

        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->dispatch(new UpdateSettingCommand('disposable-agents.account', $preferred));
        $this->dispatch(new UpdateSettingCommand('disposable-agents.model', 'gpt-6.1-terra'));
        $this->dispatch(new UpdateSettingCommand('disposable-agents.effort', 'high'));

        $this->docker->output = $this->recorded('codex-disposable.jsonl');

        $reply = $this->ask()->get();
        $start = $this->docker->startedContainers[0];

        $this->assertStringContainsString($reply->name, $this->recorded('codex-disposable.jsonl'));
        $this->assertSame('gpt-6.1-terra', $this->valueAfter('--model', $start));
        $this->assertContains('shell_tool', $start->command);
    }

    public function test_an_account_that_gives_no_reply_is_followed_by_the_next(): void
    {
        $this->heldAccount(new CodexAccountProvider(), 'Main');
        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->docker->containerOutputs = [
            $this->recorded('claude-disposable-gave-up.json'),
            $this->recorded('codex-disposable.jsonl'),
        ];

        $reply = $this->ask()->get();

        $this->assertCount(2, $this->docker->startedContainers);
        $this->assertStringContainsString($reply->name, $this->recorded('codex-disposable.jsonl'));
    }

    public function test_an_account_whose_sign_in_is_refused_is_marked_and_the_next_answers(): void
    {
        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $refused = $this->heldAccount(new CodexAccountProvider(), 'Refused');

        $error = ['message' => 'unexpected status 401 Unauthorized'];

        $this->docker->containerOutputs = [
            json_encode(['type' => 'turn.failed', 'error' => $error])."\n",
            $this->recorded('claude-disposable.json'),
        ];

        $this->docker->containerExitCodes = [1, 0];

        $this->assertTrue($this->ask()->isDefined());
        $this->assertTrue(Account::query()->findOrFail($refused)->sign_in_refused_at->isDefined());
    }

    public function test_without_an_account_the_question_is_refused_and_nothing_starts(): void
    {
        $this->assertRefused();

        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_a_user_is_answered_on_their_own_account_before_one_of_everyone_and_never_on_another_users(): void
    {
        $userId = $this->actor()->actorId();
        $own = $this->ownAccount(new ClaudeAccountProvider(), 'Own');

        $this->actor();
        $this->heldAccount(new ClaudeAccountProvider(), 'Everyone');
        $this->ownAccount(new ClaudeAccountProvider(), 'Other');

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->ask(userId: $userId);

        $this->assertStringContainsString($own, $this->loginSourceOf($this->docker->startedContainers[0]));
    }

    public function test_the_account_of_the_setting_is_left_alone_for_a_user_who_may_not_use_it(): void
    {
        $others = $this->ownAccount(new ClaudeAccountProvider(), 'Other');

        $this->dispatch(new UpdateSettingCommand('disposable-agents.account', $others));

        $userId = $this->actor()->actorId();
        $everyone = $this->heldAccount(new ClaudeAccountProvider(), 'Everyone');

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->ask(userId: $userId);

        $this->assertStringContainsString($everyone, $this->loginSourceOf($this->docker->startedContainers[0]));
    }

    public function test_the_account_of_the_setting_leads_the_users_own(): void
    {
        $preferred = $this->heldAccount(new ClaudeAccountProvider(), 'Preferred');
        $userId = $this->actor()->actorId();

        $this->ownAccount(new ClaudeAccountProvider(), 'Own');

        $this->dispatch(new UpdateSettingCommand('disposable-agents.account', $preferred));

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->ask(userId: $userId);

        $this->assertStringContainsString($preferred, $this->loginSourceOf($this->docker->startedContainers[0]));
    }

    public function test_another_users_own_account_answers_neither_a_user_nor_work_without_one(): void
    {
        $userId = $this->actor()->actorId();

        $this->actor();
        $this->ownAccount(new ClaudeAccountProvider(), 'Other');

        $this->assertRefused($userId);
        $this->assertRefused();
        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_each_try_is_counted_once_on_the_account_that_paid_also_without_an_answer(): void
    {
        $codexId = $this->heldAccount(new CodexAccountProvider(), 'Main');
        $claudeId = $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->docker->containerOutputs = [
            $this->recorded('claude-disposable-gave-up.json'),
            $this->recorded('codex-disposable.jsonl'),
        ];

        $this->ask();

        ($this->app->make(DisposableUsageRecorder::class))();

        $this->assertSame(10791, Account::query()->findOrFail($claudeId)->currentWeekTokens());
        $this->assertSame(3909, Account::query()->findOrFail($codexId)->currentWeekTokens());
        $this->assertDatabaseCount('driver_runs', 0);
        $this->assertDatabaseCount('agents', 0);
        $this->assertDatabaseCount('inboxes', 0);
    }

    public function test_a_question_that_may_have_its_answer_is_never_paid_for_again(): void
    {
        $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->assertTrue($this->ask('chat-1')->isDefined());
        $this->assertTrue($this->ask('chat-1')->isEmpty());
        $this->assertCount(1, $this->docker->startedContainers);

        $this->assertTrue($this->ask('chat-2')->isDefined());
        $this->assertCount(2, $this->docker->startedContainers);
    }

    #[TestWith(['claude-disposable.json', 1, ''], 'an exit code that is not 0')]
    #[TestWith(['claude-disposable.json', 0, "\n{\"type\":\"resu"], 'an answer that is cut off')]
    public function test_an_answer_of_a_driver_that_did_not_end_well_is_not_used_but_counted(
        string $recording,
        int $exitCode,
        string $tail,
    ): void {
        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Main');

        $this->docker->output = rtrim($this->recorded($recording)).$tail;
        $this->docker->exitCode = $exitCode;

        $this->assertTrue($this->ask()->isEmpty());
        $this->assertSame(1471, Account::query()->findOrFail($accountId)->currentWeekTokens());
    }

    public function test_a_codex_answer_without_the_end_of_its_turn_is_not_used(): void
    {
        $this->heldAccount(new CodexAccountProvider(), 'Main');

        $lines = explode("\n", trim($this->recorded('codex-disposable.jsonl')));

        $this->docker->output = implode("\n", array_slice($lines, 0, -1));

        $this->assertTrue($this->ask()->isEmpty());
    }

    public function test_an_account_whose_limit_is_used_up_is_left_alone(): void
    {
        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Main');
        $limit = UsageLimitData::ofReport(300, 100, now()->addHour()->getTimestamp());

        $this->dispatch(new RecordUsageLimitsCommand($accountId, RecordUsageLimitsData::new([$limit])));

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->assertRefused();
        $this->assertSame([], $this->docker->startedContainers);

        $this->travel(2)->hours();

        $this->assertTrue($this->ask()->isDefined());
    }

    /**
     * The reply of a disposable agent to the prompt of the tests, asked under the key when one is given.
     *
     * @param  string  $requestKey
     * @param  string  $userId
     * @return Option<NamedReply>
     */
    private function ask(string $requestKey = '', string $userId = ''): Option
    {
        $agent = $this->app->make(Contracts\DisposableAgent::class);

        $key = Option::fromValue($requestKey, '');

        return $agent->ask(self::PROMPT, NamedReply::class, $key, Option::fromValue($userId, ''));
    }

    /**
     * Asserts that no account may be used to answer the user.
     */
    private function assertRefused(string $userId = ''): void
    {
        try {
            $this->ask(userId: $userId);

            $this->fail('The question was not refused.');
        } catch (DisposableAgentRefused $refused) {
            $this->assertSame('disposable_agent.no_account', $refused->refusal);
        }
    }

    /**
     * Where the login the container was given comes from.
     */
    private function loginSourceOf(ContainerStart $start): string
    {
        return $start->mounts[2]->source->get();
    }

    /**
     * The word after the flag on the command line of the container.
     */
    private function valueAfter(string $flag, ContainerStart $start): string
    {
        $position = array_search($flag, $start->command, true);

        $this->assertIsInt($position, "The command has no {$flag}.");

        return $start->command[$position + 1];
    }

    /**
     * What the driver printed in the recording.
     */
    private function recorded(string $file): string
    {
        return File::get(base_path("tests/Recordings/Drivers/{$file}"));
    }
}

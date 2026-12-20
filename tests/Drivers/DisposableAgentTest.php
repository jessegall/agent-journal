<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\DisposableAgent;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;

#[EngineTest(DisposableAgent::class)]
final class DisposableAgentTest extends AgentContainerTestCase
{
    /**
     * The prompt the tests ask.
     */
    private const string PROMPT = 'Give this chat a name: the export of invoices crashes when a row is empty';

    /**
     * The name that stands in for a reply.
     */
    private const string FALLBACK = 'No name';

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

    public function test_it_gives_the_reply_in_the_class_that_was_asked_for(): void
    {
        $this->account(new ClaudeAccountProvider());

        $this->docker->output = $this->recorded('claude-disposable.json');

        $reply = $this->ask();

        $this->assertStringContainsString($reply->name, $this->docker->output);
    }

    public function test_its_program_gets_the_prompt_the_login_and_nothing_else(): void
    {
        $this->account(new ClaudeAccountProvider());

        $this->docker->output = $this->recorded('claude-disposable.json');

        $this->ask();

        $start = $this->docker->startedContainers[0];
        $targets = array_map(static fn (Mount $mount): string => $mount->target, $start->mounts);

        $this->assertSame([
            Mount::PROMPT_FOLDER,
            '/etc/claude-code',
            new ClaudeAccountProvider()->loginFilePathInContainer(),
        ], $targets);

        $this->assertSame([], $start->environment->entries());
        $this->assertSame([], $start->hosts);
        $this->assertSame([], $start->labels);
        $this->assertSame('haiku', $this->valueAfter('--model', $start));
        $this->assertSame('low', $this->valueAfter('--effort', $start));
        $this->assertContains('--tools=', $start->command);
        $this->assertContains('--setting-sources=', $start->command);
        $this->assertContains('--strict-mcp-config', $start->command);
        $this->assertContains('--disable-slash-commands', $start->command);
        $this->assertContains('--no-session-persistence', $start->command);
        $this->assertJsonStringEqualsJsonString(json_encode(NamedReply::schema()), $this->valueAfter('--json-schema', $start));
        $this->assertSame(__('core.drivers.disposable_agent.instruction'), $this->valueAfter('--system-prompt', $start));
        $this->assertDirectoryDoesNotExist($start->mounts[0]->source->get());
    }

    public function test_the_account_the_model_and_the_effort_of_the_settings_are_used(): void
    {
        $preferred = $this->account(new CodexAccountProvider());

        $this->account(new ClaudeAccountProvider());

        $this->dispatch(new UpdateSettingCommand('disposable-agents.account', $preferred));
        $this->dispatch(new UpdateSettingCommand('disposable-agents.model', 'gpt-6.1-terra'));
        $this->dispatch(new UpdateSettingCommand('disposable-agents.effort', 'high'));

        $this->docker->output = $this->recorded('codex-disposable.jsonl');

        $reply = $this->ask();
        $start = $this->docker->startedContainers[0];

        $this->assertStringContainsString($reply->name, $this->recorded('codex-disposable.jsonl'));
        $this->assertSame('gpt-6.1-terra', $this->valueAfter('--model', $start));
        $this->assertContains('model_reasoning_effort="high"', $start->command);
        $this->assertContains('shell_tool', $start->command);
    }

    public function test_an_account_that_gives_no_reply_is_followed_by_the_next(): void
    {
        $this->account(new CodexAccountProvider());
        $this->account(new ClaudeAccountProvider());

        $this->docker->containerOutputs = [
            $this->recorded('claude-disposable-gave-up.json'),
            $this->recorded('codex-disposable.jsonl'),
        ];

        $reply = $this->ask();

        $this->assertCount(2, $this->docker->startedContainers);
        $this->assertStringContainsString($reply->name, $this->recorded('codex-disposable.jsonl'));
    }

    public function test_without_an_account_the_fallback_stands_in_and_nothing_starts(): void
    {
        $this->assertSame(self::FALLBACK, $this->ask()->name);
        $this->assertSame([], $this->docker->startedContainers);
    }

    /**
     * The reply of a disposable agent to the prompt of the tests.
     */
    private function ask(): NamedReply
    {
        $agent = $this->app->make(Contracts\DisposableAgent::class);

        return $agent->ask(self::PROMPT, NamedReply::class, static fn (): NamedReply => new NamedReply(self::FALLBACK));
    }

    /**
     * An account of the provider with a login, by its id.
     */
    private function account(AccountProvider $provider): string
    {
        $accountId = (string) Str::ulid();
        $data = CreateAccountData::new($provider, 'a-fake-login', $provider->label());

        $this->dispatch(new CreateAccountCommand($accountId, $data));

        return $accountId;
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
     * What the program printed in the recording.
     */
    private function recorded(string $file): string
    {
        return File::get(base_path("tests/Recordings/Drivers/{$file}"));
    }
}

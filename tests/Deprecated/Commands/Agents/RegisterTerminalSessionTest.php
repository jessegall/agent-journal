<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Actors\ActorReference;
use App\Agents\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionToken;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A linked folder's launcher registers a new terminal chat: an agent in the folder's project with its own session on
 * the program's terminal driver, placed in the folder and signed in with the token the launcher made; a folder no
 * longer linked and a model the driver lacks are refused.
 */
#[TestsCommand(RegisterTerminalSessionCommand::class)]
final class RegisterTerminalSessionTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The registration reads one snapshot, so it runs in its own committed transaction and the test empties these.
     */
    protected const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private const string TOKEN = 'token-the-launcher-made';

    private HostMachineFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = $this->journal->owner()->installProfiles()->linkedFolder('/Users/lee/shop', 'lees-mac');
    }

    public function test_a_new_agent_runs_in_the_folder_on_the_commands_terminal_driver(): void
    {
        $sessionId = $this->register('haiku');

        $session = AgentSessionResolver::one($sessionId)->resolve();
        $agent = AgentResolver::option($session->agent_id)->resolve()->get();
        $position = [
            $session->driver_key->key,
            $session->host_machine_folder_id,
            $session->terminal_name,
            $agent->project_id,
        ];
        $this->assertSame(['terminal-claude', $this->folder->id, 'tty-a1b2', $this->folder->project_id], $position);
        $expected = SessionToken::digestOf(self::TOKEN);
        $actual = $session->load('sessionToken')->sessionToken?->token_hash;
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_folders_owner_gets_a_chat_with_the_new_agent(): void
    {
        $session = AgentSessionResolver::one($this->register('haiku'))->resolve();

        $members = InboxMemberGroup::of([ActorReference::forAgent($session->agent_id), $this->folder->owningActor()]);
        $chat = Inbox::query()->addressedTo($members)->first() ?? $this->fail('The owner has no chat with the terminal agent.');
        $this->assertNull($chat->name);
    }

    public function test_a_folder_no_longer_linked_is_refused(): void
    {
        $this->journal->asOwner(new RemoveProjectCommand($this->folder->project_id));

        $this->expectExceptionObject(ProjectFolderRefused::folderUnlinked());

        $this->register('haiku');
    }

    public function test_a_model_the_driver_lacks_is_refused(): void
    {
        $this->expectException(SessionSettingRefused::class);

        $this->register('gpt-6-luna');
    }

    private function register(string $model): string
    {
        $digest = SessionToken::digestOf(self::TOKEN);
        $command = new RegisterTerminalSessionCommand(
            $this->folder->project_id,
            'claude',
            'Shop chat',
            'tty-a1b2',
            $digest,
            $model,
            'low',
        );

        $registration = $this->journal->asSystem($command,
            'terminal registration',
        )->get();

        return $registration->session;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

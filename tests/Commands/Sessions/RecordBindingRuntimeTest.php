<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Accounts\Enums\CommandEntry;
use App\Bus\JournalCommands;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use App\Models\Agents\AgentRuntime;
use App\Models\Projects\ProjectBinding;
use App\Sessions\Commands\RecordBindingRuntime\RecordBindingRuntimeCommand;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\CommitsHookRows;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\WithActiveAccount;
use Tests\TestCase;

/**
 * A start through a binding records the runtime it opened, so the same start asked again under its id answers that
 * one runtime.
 */
#[TestsCommand(RecordBindingRuntimeCommand::class)]
final class RecordBindingRuntimeTest extends TestCase
{
    use CommitsHookRows;
    use ConnectsProjects;
    use WithActiveAccount;

    private const array TABLES = [
        'connection_audits', 'project_invitations', 'install_attempts', 'binding_runtimes', 'project_bindings',
        'project_environments', 'projects', 'agent_runtimes', 'agent_sessions', 'agents', 'hosts', 'settings_records',
        'users', 'accounts', 'active_accounts', 'inboxes', 'inbox_members',
    ];

    private const string INSTALLATION_SECRET = 'installation-secret-aaaaaaaaaaaaaaaa';

    protected function setUp(): void
    {
        parent::setUp();

        $this->chooseActiveAccounts();
        $this->app->make(JournalCommands::class)
            ->runAsJournal(CommandEntry::HostControl, 'inbox install', new InstallInboxesCommand());
    }

    public function test_a_start_asked_again_under_its_id_answers_the_one_runtime_it_opened(): void
    {
        $binding = $this->connected('the-code', self::INSTALLATION_SECRET);

        $first = $this->start($binding, ['startId' => 'start-1'])->assertCreated();
        $again = $this->start($binding, ['startId' => 'start-1'])->assertOk();

        $this->assertSame($first->json('runtime_id'), $again->json('runtime_id'));
        $this->assertSame($first->json('session_id'), $again->json('session_id'));
        $this->assertSame(1, AgentRuntime::query()->count());
    }

    /**
     * A redeemed binding whose relay reported it can run Claude Code isolated.
     */
    private function connected(string $invitationCode, string $installationSecret): ProjectBinding
    {
        $binding = $this->redeemed($invitationCode, $installationSecret);
        $this->notifyClaudeCode($installationSecret, $binding->id);

        return $binding;
    }

    private function redeemed(string $invitationCode, string $installationSecret): ProjectBinding
    {
        $this->issueLine($invitationCode);

        return ProjectBinding::query()->findOrFail($this->redeemLine($invitationCode, $installationSecret)->assertCreated()->json('bindingId'));
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function start(ProjectBinding $binding, array $changes): TestResponse
    {
        return $this->signedStart(self::INSTALLATION_SECRET, $binding, $changes);
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function signedStart(string $installationSecret, ProjectBinding $binding, array $changes): TestResponse
    {
        return $this->signedRelayCall(
            $this->relayCredential($installationSecret),
            "/host/bindings/{$binding->id}/runtimes",
            [
                'rootId' => $binding->root_id,
                'folder' => $binding->canonical_root,
                'agentId' => $binding->main_agent_id,
                'driver' => 'claude-code',
                'profile' => 'main-agent',
                'model' => 'opus',
                ...$changes,
            ],
            (string) Str::uuid(),
        );
    }
}

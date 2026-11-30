<?php

declare(strict_types=1);

namespace Tests\Wire\Hosts;

use App\Agents\Drivers\DefaultDrivers;
use App\Files\Contracts\Files;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Enums\HostProcessStatus;
use App\Http\Controllers\Agents\CreateMainAgentController;
use App\Inboxes\Values\InboxMembers;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Inboxes\Inbox;
use App\Projects\Enums\ArrangementType;
use App\Support\ActorReference;
use App\Values\FilePath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Assertions\Assert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Hosts\TestHost;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\Recordings\TestScenario;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Support\WithActiveAccount;
use Tests\TestCase;

/**
 * A new chat's whole start as it was recorded on the real local setup: Home's New chat makes a main agent, its first
 * message starts it under the message's key on the played Docker daemon, and it answers. A start the real daemon
 * refused, such as one that mounts a folder the daemon lacks, makes a call the recording does not hold and fails here.
 */
#[OverTheWire]
#[TimeLimit(seconds: 240, reason: 'It runs the real host, a played Docker daemon and a served journal through a start and a turn.')]
final class NewChatStartTest extends TestCase
{
    use CommitsHookRows;
    use WithActiveAccount;

    private const array TABLES = [
        'hosts',
        'host_processes',
        'host_instructions',
        'host_driver_images',
        'agents',
        'agent_sessions',
        'agent_start_choices',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'agent_runtimes',
        'driver_requests',
        'driver_turns',
        'accounts',
        'active_accounts',
        'session_processes',
        'session_requests',
        'inboxes',
        'inbox_members',
        'messages',
        'links',
        'users',
    ];

    public function test_a_new_chats_first_message_starts_its_agent_and_it_answers_as_recorded(): void
    {
        $this->journal->owner()
            ->scenario('claude-code/new-chat', fn (TestScenario $chat) => $chat
                ->play()
                ->assertPlayedWhole());
    }

    /** @return iterable<string, array{ArrangementType}> */
    public static function arrangements(): iterable
    {
        yield 'host' => [ArrangementType::Local];

        yield 'container' => [ArrangementType::Contained];
    }

    #[DataProvider('arrangements')]
    public function test_a_new_chat_without_a_project_answers_two_messages(ArrangementType $arrangement): void
    {
        $files = $this->journal->service(Files::class);

        $files->scratchFolder(function (FilePath $root) use ($files, $arrangement): void {
            $journal = $this->journal->owner()->showDriverArrangements();
            $folder = $files->realPath($root);

            if ($arrangement->isContained()) {
                $journal->arrangeContainedJournal()->enrollContainedHost('Scratch', [$folder]);
            } else {
                $journal->enrollHost('Scratch', [$folder]);
            }

            $journal->runTestHost('Scratch', fn (TestHost $host) => $host->chooseActiveAccounts());

            $headers = ['Idempotency-Key' => 'new-chat-no-project'];
            $body = [
                'driver' => DefaultDrivers::CLAUDE_CODE,
                'model' => 'claude-opus-5-5',
                'effort' => 'medium',
            ];
            $journal->route('POST', 'agents.create-main', payload: $body, headers: $headers)->assertRedirect();
            $agent = Agent::query()->sole();
            $journal->route('POST', 'agents.create-main', payload: $body, headers: $headers)
                ->assertRedirect()->assertInertiaFlash(CreateMainAgentController::CREATED_AGENT, $agent->id);

            $this->assertTrue($agent->projectOwner()->isGlobal());
            $this->assertSame(1, Agent::query()->count());
            $this->assertNotNull($agent->current_session_id);
            $session = AgentSession::query()->findOrFail($agent->current_session_id);
            $this->assertSame($body['effort'], $session->effort);
            $inbox = Inbox::findAddressedTo(new InboxMembers([
                ActorReference::of($journal->ownerUser()),
                ActorReference::of($agent),
            ]));
            $this->assertNotNull($inbox);
            $journal->rememberAgent('Scratch', $agent);

            $message = ['inboxId' => $inbox->id, 'agent' => $agent->id, 'expectedSessionId' => $agent->current_session_id];
            $journal->route('POST', 'chat.send', payload: [...$message, 'body' => 'Run: ls.'])->assertRedirect();
            $journal->withAgent('Scratch', fn (TestAgent $scratch) => $scratch
                ->proveStart(HostProcessPurpose::AgentTurn, 'first-turn')
                ->process('first-turn', fn (TestHostProcess $turn) => $turn->driveUntil($this->answered('first-turn'))));
            $this->assertSame($body['effort'], $session->refresh()->effort);

            $journal->route('POST', 'chat.send', payload: [...$message, 'body' => 'Run: ls.'])->assertRedirect();
            $journal->withAgent('Scratch', fn (TestAgent $scratch) => $scratch
                ->awaitNextProcess(HostProcessPurpose::AgentTurn, $journal->hostProcessCalled('first-turn')->id)
                ->nameProcess('second-turn', HostProcessPurpose::AgentTurn)
                ->process('second-turn', fn (TestHostProcess $turn) => $turn->driveUntil($this->answered('second-turn'))));
        });
    }

    private function answered(string $process): \Closure
    {
        return fn (Assert $journal) => $journal
            ->where("hostProcesses.{$process}.status", HostProcessStatus::Exited)
            ->where("hostProcesses.{$process}.outputOffset", fn (int $offset) => $offset > 0);
    }
}

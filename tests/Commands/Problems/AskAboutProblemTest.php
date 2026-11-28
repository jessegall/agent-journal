<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Models\Agents\Agent;
use App\Models\Messages\Message;
use App\Models\Problems\Problem;
use App\Problems\Commands\AskAboutProblem\AskAboutProblemCommand;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\UnavailableConversation;
use App\Problems\Values\ProblemHelpRecipient;
use App\Problems\Values\ProblemHelpStart;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemVersion;
use App\Sessions\Contracts\AgentDirectory;
use Carbon\CarbonImmutable;
use Domain\Chat\ChatDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\CommitsHookRows;
use Tests\TestCase;

/**
 * The owner hands a problem to an agent in their pair chat: one plain message with the problem and the note, the
 * problem linked to that chat, the chat's route answered; a retry or a second tab on the same version gets the same
 * chat and no second message, a stale version or a retired agent is refused with nothing committed, and without Chat
 * nothing is made at all (doc section 27). Chat is booted, as the handoff is written in its pair chat.
 */
#[TestsCommand(AskAboutProblemCommand::class)]
final class AskAboutProblemTest extends TestCase
{
    use CommitsHookRows;

    /**
     * A message numbers itself in a repeatable-read transaction of its own, which a wrapping test transaction would
     * refuse, so the test commits its rows.
     */
    private const array TABLES = ['problems', 'problem_changes', 'messages', 'inboxes', 'inbox_members', 'agents'];

    /**
     * The domains this test uses beside core: Chat binds the pair chat a handoff is written in.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The agent asked runs a session, so the handoff writes to it and starts nothing.
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'main-agent')->startSession('Agent 2', 'running');
    }

    public function test_asking_an_agent_sends_one_plain_message_and_links_the_problem_to_its_chat(): void
    {
        $problem = $this->problem();

        $url = $this->journal->run($this->ask($problem, 'It started after I moved the Mac.'), 'ask-1');

        $linked = Problem::query()->findOrFail($problem->id);
        $messages = Message::query()->inInbox((string) $linked->inbox_id)->get();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('The host mac-1.home has failed to reach the journal', $messages[0]->body);
        $this->assertStringContainsString('It started after I moved the Mac.', $messages[0]->body);
        $this->assertStringNotContainsString('http', $messages[0]->body);
        $this->assertSame([$this->agentId(), $messages[0]->id], [$linked->recipient_id, $linked->message_id]);
        $this->assertStringContainsString((string) $linked->inbox_id, $url);
    }

    public function test_a_retry_or_a_second_tab_on_the_same_version_gets_the_same_chat_and_no_second_message(): void
    {
        $problem = $this->problem();
        $ask = $this->ask($problem, '');

        $first = $this->journal->run($ask, 'ask-1');
        $retry = $this->journal->run($ask, 'ask-1');
        $otherTab = $this->journal->run($ask, 'ask-2');

        $linked = Problem::query()->findOrFail($problem->id);
        $this->assertSame([$first, $first], [$retry, $otherTab]);
        $this->assertSame(1, Message::query()->inInbox((string) $linked->inbox_id)->count());
    }

    public function test_a_stale_version_is_refused_and_commits_nothing(): void
    {
        $problem = $this->problem();
        $stale = new AskAboutProblemCommand(
            new ProblemVersion($problem->id, $problem->version + 1),
            $this->recipient(),
            'a note',
        );

        $this->assertThrows(fn () => $this->journal->run($stale), ProblemRefused::class);
        $this->assertNull(Problem::query()->findOrFail($problem->id)->inbox_id);
    }

    public function test_without_chat_a_new_agent_is_never_made(): void
    {
        $this->app->instance(ProblemConversation::class, new UnavailableConversation());
        $problem = $this->problem();
        $agents = Agent::query()->count();
        $start = new ProblemHelpStart('claude-code', 'opus', null);

        $this->assertThrows(
            fn () => $this->journal->run(new AskAboutProblemCommand($this->version($problem), $start, '')),
            ProblemRefused::class,
        );
        $this->assertSame($agents, Agent::query()->count());
    }

    private function ask(Problem $problem, string $note): AskAboutProblemCommand
    {
        return new AskAboutProblemCommand($this->version($problem), $this->recipient(), $note);
    }

    private function version(Problem $problem): ProblemVersion
    {
        return new ProblemVersion($problem->id, $problem->version);
    }

    private function recipient(): ProblemHelpRecipient
    {
        $agent = $this->app->make(AgentDirectory::class)->visibleAgent($this->agentId());

        return new ProblemHelpRecipient($agent->agentId, $agent->sessionId);
    }

    private function agentId(): string
    {
        return $this->journal->agentCalled('Agent 2')->id;
    }

    private function problem(): Problem
    {
        return Problem::create(new ProblemObservation(
            new ProblemSubject(ProblemType::HostLink, '01JHOST0000000000000000001'),
            ProblemSeverity::Error,
            'Host mac-1.home',
            CarbonImmutable::parse('2026-11-28 15:13:00'),
            'The host mac-1.home has failed to reach the journal since 15:13',
            ProblemReason::CallRefused,
            "The journal refused the host's call (status 500).",
            'Check that the machine is awake and online.',
            null,
            null,
        ));
    }
}

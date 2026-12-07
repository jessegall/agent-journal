<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Agents\Models\Agent;
use App\Messages\Models\Message;
use Carbon\CarbonImmutable;
use Domain\Chat\ChatDomain;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Problems\Commands\RequestProblemHelp\RequestProblemHelpCommand;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemHelpRecipient;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Tests\Support\CommitsHookRecords;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner hands a problem to an agent in their pair chat: one plain message with the problem and the note, the
 * problem linked to that chat, the chat's route answered.
 */
#[TestsCommand(RequestProblemHelpCommand::class)]
final class RequestProblemHelpTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * A message numbers itself in a repeatable-read transaction of its own, which a wrapping test transaction would
     * refuse, so the test commits its rows.
     */
    private const array TABLES = [
        'problems',
        'problem_changes',
        'links',
        'messages',
        'inboxes',
        'inbox_members',
        'agents',
    ];

    /**
     * The domains this test uses beside core: Chat binds the pair chat a handoff is written in.
     */
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The agent asked runs a session, so the handoff writes to it and starts nothing.
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent')->startSession('Agent 2', 'running');
    }

    public function test_asking_an_agent_sends_one_plain_message_and_links_the_problem_to_its_chat(): void
    {
        $problem = $this->problem();

        $note = 'It started after I moved the Mac.';
        $url = $this->journal->run($this->requestCommand($problem, $note), 'ask-1')->get()->url;

        $linked = Problem::query()->findOrFail($problem->id);
        $messages = Message::query()->inInbox((string) $linked->inbox_id)->get();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString($linked->observation->title, $messages[0]->body);
        $this->assertStringContainsString($note, $messages[0]->body);
        $this->assertStringNotContainsString('http', $messages[0]->body);
        $this->assertSame($this->agentId(), $linked->recipient_id);
        $this->journal->assertLinked($linked, $messages[0]);
        $this->assertStringContainsString((string) $linked->inbox_id, $url);
    }

    public function test_a_retry_or_a_second_tab_on_the_same_version_gets_the_same_chat_and_no_second_message(): void
    {
        $problem = $this->problem();
        $command = $this->requestCommand($problem, '');

        $first = $this->journal->run($command, 'ask-1')->get()->url;
        $retry = $this->journal->run($command, 'ask-1')->get()->url;
        $otherTab = $this->journal->run($command, 'ask-2')->get()->url;

        $linked = Problem::query()->findOrFail($problem->id);
        $this->assertSame([$first, $first], [$retry, $otherTab]);
        $this->assertSame(1, Message::query()->inInbox((string) $linked->inbox_id)->count());
    }

    public function test_a_stale_version_is_refused_and_commits_nothing(): void
    {
        $problem = $this->problem();

        $stale = new RequestProblemHelpCommand(
            new ProblemVersion($problem->id, $problem->version + 1),
            $this->recipient(),
            'a note',
        );

        $this->assertThrows(fn () => $this->journal->run($stale), ProblemRefused::class);
        $this->assertNull(Problem::query()->findOrFail($problem->id)->inbox_id);
    }

    private function requestCommand(Problem $problem, string $note): RequestProblemHelpCommand
    {
        return new RequestProblemHelpCommand($this->version($problem), $this->recipient(), $note);
    }

    private function version(Problem $problem): ProblemVersion
    {
        return new ProblemVersion($problem->id, $problem->version);
    }

    private function recipient(): ProblemHelpRecipient
    {
        $agent = $this->app->make(ChatAgentReader::class)->visibleAgent($this->agentId());

        return new ProblemHelpRecipient($agent->agentId, $agent->sessionDetails->sessionId);
    }

    private function agentId(): string
    {
        return $this->journal->agentCalled('Agent 2')->id;
    }

    private function problem(): Problem
    {
        return Problem::create(new ProblemObservation(
            new ProblemSubject(ProblemType::InstallationService, '01JHOST0000000000000000001'),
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

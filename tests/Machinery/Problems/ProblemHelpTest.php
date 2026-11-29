<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\ProblemHelp;
use App\Problems\UnavailableConversation;
use App\Problems\Values\ProblemPicker;
use App\Support\ActorReference;
use Domain\Chat\ChatDomain;
use Illuminate\Http\Request;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The Ask for help picker lists the agents the owner may hand a problem to with their state and session, finds them
 * by name, and reads the new agent's start choices only when asked; without Chat, or for anyone else, it reads
 * nothing (stories 'An owner asks a running agent', 'An owner asks a sleeping agent').
 */
#[TestsMachinery(ProblemHelp::class)]
final class ProblemHelpTest extends TestCase
{
    use RefreshHookDatabase;

    private ActorReference $owner;

    /**
     * The domains this test uses beside core: Chat answers who can be asked for help.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles()->owner()->idleAgent('Agent 2', 'main-agent')->idleAgent('Agent 3', 'main-agent');
        $this->owner = $this->app->make(JournalAdmission::class)->owner();
    }

    public function test_the_agents_with_their_state_and_session_and_no_start_choices_unless_asked(): void
    {
        $page = $this->help()->page($this->owner, $this->picker([]));

        $labels = array_map(fn ($recipient) => $recipient->label, $page->recipients);
        $this->assertContains($this->journal->agentCalled('Agent 2')->name, $labels);
        $this->assertContains($this->journal->agentCalled('Agent 3')->name, $labels);
        $this->assertNotSame('', $page->recipients[0]->state);
        $this->assertSame([], $page->startAccounts);
    }

    public function test_a_search_finds_agents_by_name(): void
    {
        $page = $this->help()->page($this->owner, $this->picker(['helpQuery' => 'agent 3']));

        $this->assertSame(['Agent 3'], array_map(fn ($recipient) => $recipient->label, $page->recipients));
    }

    public function test_start_choices_are_read_when_a_new_agent_is_chosen(): void
    {
        $page = $this->help()->page($this->owner, $this->picker(['helpChooseStart' => '1']));

        $this->assertNotSame([], $page->startAccounts);
    }

    public function test_without_chat_the_picker_reads_nothing(): void
    {
        $this->app->instance(ProblemConversation::class, new UnavailableConversation());

        $this->expectException(ProblemRefused::class);

        $this->help()->page($this->owner, $this->picker([]));
    }

    public function test_anyone_but_the_owner_reads_nothing(): void
    {
        $this->journal->user('Kim')->actAs('Kim');

        $this->expectException(ProblemRefused::class);

        $this->help()->page($this->owner, $this->picker([]));
    }

    private function help(): ProblemHelp
    {
        return $this->app->make(ProblemHelp::class);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function picker(array $query): ProblemPicker
    {
        return ProblemPicker::fromRequest(Request::create('/', 'GET', $query), $this->owner);
    }
}

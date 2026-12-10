<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery\Problems;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Contracts\ProblemHandoff;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\TestCase;
use Domain\Problems\Dtos\ProblemPicker;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Support\ProblemHelp;
use Domain\Problems\Support\UnavailableProblemHandoff;
use Illuminate\Http\Request;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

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
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles()->owner()->idleAgent('Agent 2', 'agent')->idleAgent('Agent 3', 'agent');
        $this->owner = $this->app->make(AccessConfiguration::class)->owner();
    }

    public function test_the_agents_with_their_state_and_session(): void
    {
        $page = $this->help()->page($this->owner, $this->picker([]));

        $labels = array_map(fn ($recipient) => $recipient->label, $page->recipients);
        $this->assertContains($this->journal->agentCalled('Agent 2')->name, $labels);
        $this->assertContains($this->journal->agentCalled('Agent 3')->name, $labels);
        $this->assertNotSame('', $page->recipients[0]->state);
    }

    public function test_a_search_finds_agents_by_name(): void
    {
        $page = $this->help()->page($this->owner, $this->picker(['helpQuery' => 'agent 3']));

        $expected = [$this->journal->agentCalled('Agent 3')->name];
        $actual = array_map(fn ($recipient) => $recipient->label, $page->recipients);
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_without_chat_the_picker_reads_nothing(): void
    {
        $this->app->instance(ProblemHandoff::class, new UnavailableProblemHandoff());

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

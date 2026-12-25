<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Dto;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Contracts\AgentAccessReader;
use Domain\Profiles\Dto\AgentAccess;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AgentAccess::class)]
final class AgentAccessTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsProfiles;

    private const array SERVER = ['address' => '203.0.113.7', 'port' => 22];

    private const array BUILD_SERVER = ['address' => '203.0.113.8', 'port' => 22];

    private Actor $agent;

    private Actor $child;

    /**
     * An agent and the subagent it started inside its driver.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $host = $this->host();

        $this->agent = $host;
        $this->child = $this->startedChildOf($host, $this->runOf($host->actorId(), 'claude'));
    }

    public function test_a_subagent_on_a_wide_profile_may_no_more_than_the_agent_above_it(): void
    {
        $limited = $this->profile(['access' => [
            'tools' => ['read'],
            'journalTools' => ['tasks_index'],
            'addresses' => [self::SERVER],
            'canDispatchSubagents' => false,
            'grants' => ['secrets' => ['shared']],
        ]]);

        $wide = $this->profile(['access' => [
            'addresses' => [self::SERVER, self::BUILD_SERVER],
            'canDispatchSubagents' => true,
            'grants' => ['secrets' => ['shared', 'own']],
        ]]);

        $this->putOn($limited, $this->agent);
        $this->putOn($wide, $this->child);

        $rights = self::rightsOf($this->accessOf($this->agent));

        $this->assertSame([
            'addresses' => ['203.0.113.7:22'],
            'web' => false,
            'docker' => false,
            'secrets' => ['shared'],
            'mayRunAutomations' => false,
            'mayDispatch' => false,
            'journalTools' => ['tasks_index'],
        ], $rights);

        $this->assertSame($rights, self::rightsOf($this->accessOf($this->child)));
    }

    public function test_a_subagent_on_a_limited_profile_may_less_than_the_agent_above_it(): void
    {
        $this->putOn($this->profile(), $this->agent);
        $this->putOn($this->profile(['access' => ['tools' => ['read']]]), $this->child);

        $this->assertTrue($this->accessOf($this->agent)->allowsWeb());
        $this->assertFalse($this->accessOf($this->child)->allowsWeb());
    }

    public function test_a_subagent_without_a_profile_gets_nothing_that_is_granted_and_the_other_limits_hold(): void
    {
        $this->putOn($this->profile(['access' => [
            'tools' => ['read'],
            'addresses' => [self::SERVER],
            'grants' => ['secrets' => ['shared']],
        ]]), $this->agent);

        $access = $this->accessOf($this->child);

        $this->assertSame([], $access->grantsOf('secrets'));
        $this->assertSame(['203.0.113.7:22'], $access->addresses());
        $this->assertFalse($access->allowsWeb());
    }

    public function test_an_agent_on_no_profile_uses_the_web_and_reaches_nothing_else(): void
    {
        $access = $this->accessOf($this->agent);

        $this->assertTrue($access->allowsWeb());
        $this->assertTrue($access->dispatchRefusal()->isEmpty());
        $this->assertSame([], $access->addresses());
        $this->assertFalse($access->allowsDocker());
        $this->assertFalse($access->canOpenAddresses());
    }

    /**
     * What the agent may do, by the question.
     *
     * @return array<string, mixed>
     */
    private static function rightsOf(AgentAccess $access): array
    {
        return [
            'addresses' => $access->addresses(),
            'web' => $access->allowsWeb(),
            'docker' => $access->allowsDocker(),
            'secrets' => $access->grantsOf('secrets'),
            'mayRunAutomations' => $access->refusalOfJournalTool('automations_run')->isEmpty(),
            'mayDispatch' => $access->dispatchRefusal()->isEmpty(),
            'journalTools' => $access->journalToolsAmong(['tasks_index', 'automations_run']),
        ];
    }

    private function accessOf(Actor $agent): AgentAccess
    {
        return $this->app->make(AgentAccessReader::class)->accessOf($agent->actorId());
    }

    private function putOn(ProfileResource $profile, Actor $agent): void
    {
        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));
    }
}

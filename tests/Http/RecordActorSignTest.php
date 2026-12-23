<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Middleware\RecordActorSign;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RecordActorSign::class)]
final class RecordActorSignTest extends EngineTestCase
{
    use RecordsNativeChildren;

    /**
     * The token.
     */
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_a_signed_in_users_page_request_brings_the_user_online(): void
    {
        $user = $this->actor();

        $this->get('/');

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $user->actorId(),
            'is_online' => true,
        ]);
    }

    public function test_a_partial_reload_a_user_causes_is_a_sign(): void
    {
        $user = $this->actor();
        $response = $this->get(route('agents.index'));
        $firstSign = $this->lastSignOf($user->actorId());

        $this->travel(2)->minutes();

        Cache::flush();

        $response->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly('results', fn (AssertableInertia $reload) => $reload->has('results')));

        $this->assertGreaterThan($firstSign, $this->lastSignOf($user->actorId()));
    }

    public function test_a_request_no_user_made_is_no_sign(): void
    {
        $user = $this->actor();

        $this->get(route('agents.index'));

        $firstSign = $this->lastSignOf($user->actorId());

        $this->travel(2)->minutes();

        Cache::flush();

        $this->withHeader('Journal-Request-Cause', 'automatic')->get(route('agents.index'))->assertOk();

        $this->assertSame($firstSign, $this->lastSignOf($user->actorId()));
    }

    public function test_an_agents_hook_call_brings_its_actor_online(): void
    {
        $this->actor();

        $actorId = $this->newActor()->actorId();

        $this->dispatch(new CreateDriverRunCommand($actorId, '01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $recording = json_decode((string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')), true);

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $recording['payloads']['shell command'])->assertOk();

        $this->assertDatabaseHas('actor_presences', [
            'actor_id' => $actorId,
            'is_online' => true,
        ]);
    }

    public function test_a_call_of_a_subagent_is_a_sign_of_the_agent_whose_driver_it_runs_in_too(): void
    {
        $this->actor();
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $json = (string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json'));
        $recording = json_decode($json, true);

        $this->withToken($this->tokenOf('claude'))
            ->postJson('/hooks/claude', $recording['payloads']['subagent tool call'])
            ->assertOk();

        foreach ([$host->actorId, $child->actorId] as $actorId) {
            $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => true]);
        }
    }

    /**
     * When the actor last gave a sign, in seconds since the epoch.
     */
    private function lastSignOf(string $actorId): int
    {
        return ActorPresence::query()->forActor($actorId)->firstOrFail()->last_sign_at->getTimestamp();
    }
}

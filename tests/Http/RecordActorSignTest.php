<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\RecordActorSign;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;

#[Tests(RecordActorSign::class)]
final class RecordActorSignTest extends EngineTestCase
{
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    public function test_a_signed_in_users_page_request_brings_the_user_online(): void
    {
        $user = $this->actor();

        $this->get('/');

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $user->getKey(), 'is_online' => true]);
    }

    public function test_a_partial_reload_a_page_sends_by_itself_is_no_sign(): void
    {
        $user = $this->actor();
        $response = $this->get(route('agents.index'));
        $firstSign = ActorPresence::query()->ofActor($user->getKey())->firstOrFail()->last_sign_at;

        $this->travel(2)->minutes();

        Cache::flush();

        $response->assertInertia(fn (AssertableInertia $page) => $page->reloadOnly('results', fn (AssertableInertia $reload) => $reload->has('results')));

        $lastSign = ActorPresence::query()->ofActor($user->getKey())->firstOrFail()->last_sign_at;

        $this->assertSame($firstSign->getTimestamp(), $lastSign->getTimestamp());
    }

    public function test_an_agents_hook_call_brings_its_actor_online(): void
    {
        $this->actor();

        $actorId = $this->newActor()->getKey();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:01JAAAAAAAAAAAAAAAAAAAAAAA', DriverRun::hashOf(self::TOKEN), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $recording = json_decode((string) file_get_contents(base_path('tests/Recordings/Hooks/claude-hooks.json')), true);

        $this->withToken(self::TOKEN)->postJson('/hooks/claude', $recording['payloads']['shell command'])->assertOk();

        $this->assertDatabaseHas('actor_presences', ['actor_id' => $actorId, 'is_online' => true]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Routes;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Http\Controllers\OpenSecretController;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OpenSecretController::class)]
final class OpenSecretControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProfiles;
    use SeedsSecrets;

    /**
     * The token.
     */
    private const string TOKEN = 'a-token-of-forty-characters-for-the-test';

    /**
     * The process id.
     */
    private const string PROCESS_ID = '01jcccccccccccccccccccccccc';

    /**
     * The value.
     */
    private const string VALUE = 'made-up-value';

    public function test_an_agent_gets_the_value_once_the_owner_put_the_token_in_its_chat(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $user = $this->actor();
        $agent = $this->runningAgent();
        $secret = $this->savedSecret(self::VALUE);
        $token = $secret->asResource()->token();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);

        $this->open($secret->id)->assertForbidden();

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, "I want {$token}."));

        $this->open($secret->id)->assertForbidden();

        $this->asActor($user, fn () => $inboxes->send($inbox->id, "Use {$token} for it."));

        $this->open($secret->id, '01jddddddddddddddddddddddd')->assertForbidden();

        $response = $this->open($secret->id)->assertOk();

        $this->assertSame(self::VALUE, $response->content());
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_an_agent_gets_the_value_of_a_secret_shared_with_its_profile(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $agent = $this->runningAgent();
        $secret = $this->savedSecret(self::VALUE);
        $profile = $this->profile(['access' => ['grants' => [ProfileSecretGrant::KEY => [$secret->id]]]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->assertSame(self::VALUE, $this->open($secret->id)->assertOk()->content());
    }

    public function test_a_token_in_a_chat_without_the_agent_gives_nothing(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $user = $this->actor();

        $this->runningAgent();

        $secret = $this->savedSecret(self::VALUE);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Alone', members: [$user]);

        $inboxes->send($inbox->id, $secret->asResource()->token());

        $this->open($secret->id)->assertForbidden();
    }

    public function test_a_command_of_a_native_subagent_gets_nothing(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $user = $this->actor();
        $agent = $this->agentActor();
        $secret = $this->savedSecret(self::VALUE);
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);

        $inboxes->send($inbox->id, "Use {$secret->asResource()->token()} for it.");

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            "inbox:{$inbox->id}",
            DriverRun::hashOf(self::TOKEN),
            StreamJsonDriver::class,
        ));

        $ofAgent = $this->segmentOf($agent, isOfSubagent: false);
        $native = $this->segmentOf($agent, isOfSubagent: true);

        $this->open($secret->id, $ofAgent)->assertOk();
        $this->open($secret->id, $native)->assertForbidden();
    }

    /**
     * A segment of a shell line of the agent, or of a native child of it.
     */
    private function segmentOf(Actor $agent, bool $isOfSubagent): string
    {
        $segment = WrappedSegmentData::from([
            'id' => (string) Str::ulid(),
            'text' => 'deploy',
        ]);

        $this->app->make(ShellSegmentCache::class)
            ->register($agent->actorId(), (string) Str::ulid(), [$segment], $isOfSubagent);

        return $segment->id;
    }

    /**
     * An agent with a process the token was made for.
     */
    private function runningAgent(): Actor
    {
        $agent = $this->agentActor();

        $this->app
            ->make(ShellSegmentCache::class)
            ->registerProcess($agent->actorId(), self::PROCESS_ID, 'deploy', self::TOKEN);

        return $agent;
    }

    public function test_a_refused_agent_hears_what_it_can_do_and_a_wrapper_of_before_still_gets_the_value(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $user = $this->actor();
        $agent = $this->runningAgent();
        $secret = $this->savedSecret(self::VALUE);
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

        $this->assertStringContainsString(
            $secret->asResource()->token(),
            $this->open($secret->id)->assertForbidden()->content(),
        );

        $this->asActor(
            $user,
            fn () => $this->domain(InboxesApi::class)->send($inbox->id, $secret->asResource()->token()),
        );

        Auth::logout();

        $headers = ['Authorization' => 'Bearer '.self::TOKEN, 'Journal-Segment' => self::PROCESS_ID];

        foreach (["/secret-values/{$secret->id}", "/secret-values/secret:{$secret->id}"] as $address) {
            $this->assertSame(self::VALUE, $this->post($address, headers: $headers)->assertOk()->content());
        }
    }

    /**
     * Asks for the value as the program that runs the agent's command does, which no user is signed in to.
     */
    private function open(string $secretId, string $processId = self::PROCESS_ID): TestResponse
    {
        Auth::logout();

        return $this->post("/line-tokens/secret/{$secretId}", headers: [
            'Authorization' => 'Bearer '.self::TOKEN,
            'Journal-Segment' => $processId,
        ]);
    }
}

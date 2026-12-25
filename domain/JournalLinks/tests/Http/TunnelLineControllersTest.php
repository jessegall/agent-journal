<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\SignIns\Enums\SignInOrigin;
use Domain\JournalLinks\Commands\CancelTunnelLine\CancelTunnelLineCommand;
use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Http\Controllers\ShowTunnelLineController;
use Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsSignInLines;

#[Tests(ShowTunnelLineController::class)]
#[Tests(TakeTunnelSignInController::class)]
final class TunnelLineControllersTest extends EngineTestCase
{
    use RunsSignInLines;

    private const string TUNLER_FILE = '.config/tunler/config.json';

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->withExceptionHandling();
        $this->actingOwner();
    }

    public function test_the_line_takes_the_sign_in_of_tunler_over(): void
    {
        $this->fakeTunlerServer();
        $this->writeInHome(self::TUNLER_FILE, $this->tunlerFile());

        $code = $this->codeFor('tunler', 2);
        $run = $this->runLine($this->scriptFor($code));

        $this->assertSame(0, $run->exitCode(), $run->errorOutput());
        $this->assertStringContainsString('smith', $this->homeFile('question'));

        $this->send($code, $this->homeFile('body'), ['username' => 'smith', 'server' => 'b.example'])->assertOk();

        $tunnel = JournalTunnel::of('tunler');

        $this->assertSame('smith', $tunnel->username->get());
        $this->assertSame('b.example', $tunnel->server->get());
        $this->assertTrue($tunnel->origin->is(SignInOrigin::Machine));
        $this->assertTrue($tunnel->is_key_shared);
        $this->assertTrue($tunnel->isUsed());
    }

    public function test_the_line_takes_the_key_of_ngrok_over(): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', "version: 3\nagent:\n    authtoken: 'ngrok_key_1' # mine\n");

        $code = $this->codeFor('ngrok');

        $this->assertSame(0, $this->runLine($this->scriptFor($code))->exitCode());
        $this->assertSame('ngrok_key_1', $this->homeFile('body'));

        $this->send($code, $this->homeFile('body'), ['username' => '', 'server' => ''])->assertOk();

        $this->assertTrue(JournalTunnel::of('ngrok')->isSignedIn());
    }

    public function test_neither_the_key_nor_the_code_shows_in_a_command_line_or_in_what_is_printed(): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', 'authtoken: ngrok_key_1');

        $code = $this->codeFor('ngrok');
        $run = $this->runLine($this->scriptFor($code));
        $shown = $this->homeFile('arguments').$run->output().$run->errorOutput().$this->homeFile('question');

        $this->assertStringNotContainsString('ngrok_key_1', $shown);
        $this->assertStringNotContainsString($code, $shown);
        $this->assertStringContainsString($code, $this->homeFile('header'));
    }

    public function test_nothing_is_sent_without_a_yes(): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', 'authtoken: ngrok_key_1');

        $run = $this->runLine($this->scriptFor($this->codeFor('ngrok')), 'n');

        $this->assertSame(0, $run->exitCode());
        $this->assertSame('', $this->homeFile('arguments'));
    }

    public function test_a_machine_without_a_sign_in_is_told_so_and_not_asked(): void
    {
        $run = $this->runLine($this->scriptFor($this->codeFor('tunler')));

        $this->assertSame(1, $run->exitCode());
        $this->assertSame(__('journal-links.tunler.nothing_found')."\n", $run->errorOutput());
        $this->assertSame('', $this->homeFile('question').$this->homeFile('arguments'));
    }

    public function test_a_code_works_once(): void
    {
        $code = $this->codeFor('ngrok');

        $this->send($code, 'ngrok_key_1')->assertOk();

        $this->send($code, 'ngrok_key_2')->assertNotFound();
        $this->get(route('journal-tunnels.line', $code))->assertNotFound();
    }

    public function test_a_code_stops_working_after_ten_minutes_and_once_it_is_cancelled(): void
    {
        $late = $this->codeFor('ngrok');

        $this->travel(11)->minutes();

        $this->send($late, 'ngrok_key_1')->assertNotFound();

        $cancelled = $this->codeFor('ngrok');

        $this->dispatch(new CancelTunnelLineCommand('ngrok'));

        $this->send($cancelled, 'ngrok_key_1')->assertNotFound();
        $this->assertFalse(JournalTunnel::of('ngrok')->isSignedIn());
    }

    public function test_a_request_without_a_code_is_not_found(): void
    {
        $this->codeFor('ngrok');

        $this->postJson(route('journal-tunnels.line.sign-in'), ['key' => 'ngrok_key_1'])->assertNotFound();
    }

    public function test_a_code_of_someone_who_is_no_owner_is_refused(): void
    {
        $this->asActor($this->newActor()->actorId(), fn (): mixed => $this->dispatch(new CreateTunnelLineCommand('ngrok')));

        $this->send(JournalTunnel::of('ngrok')->oneTimeCode()->get(), 'ngrok_key_1')->assertForbidden();
    }

    public function test_a_sign_in_the_server_refuses_is_not_kept_and_the_code_goes_on(): void
    {
        Http::fake(['*/version' => Http::response(['version' => '1']), '*/domains' => Http::response([], 401)]);

        $code = $this->codeFor('tunler');

        $this->send($code, 'old-secret', ['username' => 'smith', 'server' => 'a.example'])->assertForbidden();

        $this->assertFalse(JournalTunnel::of('tunler')->isSignedIn());
        $this->get(route('journal-tunnels.line', $code))->assertOk();
    }

    /**
     * The code of a new line for the service.
     */
    private function codeFor(string $provider, int $number = 1): string
    {
        $this->dispatch(new CreateTunnelLineCommand($provider, $number));

        return JournalTunnel::of($provider)->oneTimeCode()->get();
    }

    /**
     * The script the line fetches.
     */
    private function scriptFor(string $code): string
    {
        return (string) $this->get(route('journal-tunnels.line', $code))->assertOk()->getContent();
    }

    /**
     * Sends the key as the script does.
     *
     * @param  string  $code
     * @param  string  $key
     * @param  array<string, string>  $details
     * @return TestResponse<Response>
     */
    private function send(string $code, string $key, array $details = []): TestResponse
    {
        return $this->withToken($code)->postJson(route('journal-tunnels.line.sign-in'), ['key' => $key, ...$details]);
    }

    /**
     * Has every Tunler server take every secret.
     */
    private function fakeTunlerServer(): void
    {
        Http::fake(['*/_tunler/version' => Http::response(['version' => '1']), '*/_tunler/domains' => Http::response()]);
    }

    /**
     * The settings of the tunler program with a sign-in at two servers.
     */
    private function tunlerFile(): string
    {
        return json_encode([
            'default_host' => 'b.example',
            'hosts' => [
                'a.example' => ['user' => 'ada', 'secret' => 'secret-of-ada'],
                'b.example' => ['user' => 'smith', 'secret' => 'secret-of-smith'],
            ],
        ], JSON_THROW_ON_ERROR);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Jobs;

use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Enums\MachineProgramState;
use Domain\Machines\Events\MachineProgramKept;
use Domain\Machines\Jobs\FetchProgram;
use Domain\Machines\Jobs\SendProgram;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ProgramDownload;
use Domain\Machines\Tests\Concerns\RunsOlderProgram;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FetchProgram::class)]
final class FetchProgramTest extends EngineTestCase
{
    use RunsOlderProgram;

    private const string RELEASES = 'https://github.com/jessegall/agent-journal/releases/download';

    private const string TRUST = 'https://tuf-repo-cdn.sigstore.dev';

    private const string SERVICE = 'http://machine-trial:54714';

    private const string SECRETS = '/run/trial-connections';

    public function test_keeps_only_the_digests_of_the_named_release_fetched_from_github(): void
    {
        $this->fakeRelease(200);
        $this->fakeStoredFiles();
        $version = $this->version();
        $address = self::SERVICE."/programs/{$version}/check";
        Event::fake([MachineProgramKept::class]);

        $this->app->call([new FetchProgram(), 'handle']);

        $this->assertDatabaseHas('machine_programs', [
            'version' => $version,
            'list_digest' => hash('sha256', 'manifest'),
            'state' => MachineProgramState::Kept->value,
        ]);
        Event::assertDispatched(MachineProgramKept::class);
        $program = MachineProgram::kept($version)->get();
        $this->assertEquals([
            'mac-arm' => hash('sha256', 'mac arm'),
            'mac-intel' => hash('sha256', 'mac intel'),
            'linux-arm' => hash('sha256', 'linux arm'),
            'linux-intel' => hash('sha256', 'linux intel'),
        ], $program->digests);
        Http::assertSent(static fn (Request $request): bool => $request->url() === $address
            && $request->hasHeader('Authorization', 'Bearer '.str_repeat('b', 64))
            && $request['digest'] === hash('sha256', 'manifest'));
    }

    public function test_a_connected_older_machine_is_sent_the_release_once_it_is_kept(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $machine = $this->connectedMachine();
        $this->fakeRelease(200);
        $this->fakeStoredFiles();
        Queue::fake([SendProgram::class]);

        $this->app->call([new FetchProgram(), 'handle']);

        Queue::assertPushed(SendProgram::class, static fn (SendProgram $job): bool => $job->machineId === $machine->id);
    }

    public function test_refuses_a_release_rejected_by_connections(): void
    {
        $this->fakeRelease(422);
        $this->fakeSecret();

        $this->app->call([new FetchProgram(), 'handle']);

        $this->assertDatabaseHas('machine_programs', [
            'version' => $this->version(),
            'list_digest' => null,
            'state' => MachineProgramState::Refused->value,
            'reason' => 'seal',
        ]);
    }

    public function test_a_service_built_for_an_earlier_version_leaves_the_program_refused(): void
    {
        $this->fakeRelease(200, upload: 422);
        $this->fakeStoredFiles();
        $job = new FetchProgram()->withFakeQueueInteractions();

        $this->app->call([$job, 'handle']);

        $this->assertDatabaseHas('machine_programs', [
            'version' => $this->version(),
            'state' => MachineProgramState::Refused->value,
            'reason' => 'download',
        ]);
    }

    public function test_refuses_a_stored_binary_that_differs_from_the_github_download(): void
    {
        $this->fakeRelease(200);
        $this->fakeStoredFiles('journal-machine-linux-arm');

        $this->app->call([new FetchProgram(), 'handle']);

        $this->assertDatabaseHas('machine_programs', [
            'version' => $this->version(),
            'list_digest' => null,
            'state' => MachineProgramState::Refused->value,
            'reason' => 'files',
        ]);
    }

    public function test_a_press_that_waited_gets_its_line_once_the_program_is_kept(): void
    {
        $owner = $this->actor();
        $this->fakeSecretStorage();
        config(['app.url' => 'https://journal.example']);
        Queue::fake([FetchProgram::class, TellConnections::class]);
        $this->dispatch(new OfferProcessLineCommand());
        $this->fakeRelease(200);
        $files = $this->fakeStoredFiles();
        $files->shouldReceive('get')->passthru();
        $files->shouldReceive('exists')->passthru();

        $this->app->call([new FetchProgram(), 'handle']);

        $this->assertSame($owner->actorId(), MachineOffer::query()->sole()->actor_id);
        $this->assertSame(0, MachineLineRequest::query()->count());
    }

    public function test_an_attempt_that_fails_warns_once_shows_at_once_and_is_tried_later(): void
    {
        $this->fakeRelease(500);
        $this->fakeStoredFiles();
        $log = Log::spy();
        $job = new FetchProgram()->withFakeQueueInteractions();

        $this->app->call([$job, 'handle']);

        $job->assertReleased(60);
        $log->shouldHaveReceived('warning')->once();
        $log->shouldNotHaveReceived('error');
        $this->assertDatabaseHas('machine_programs', [
            'version' => $this->version(),
            'state' => MachineProgramState::Refused->value,
            'reason' => 'download',
        ]);
    }

    public function test_a_later_attempt_leaves_a_release_that_was_refused_a_moment_ago(): void
    {
        MachineProgram::startFetch($this->version());
        MachineProgram::refuse($this->version(), 'download');
        Http::preventStrayRequests();
        $job = new FetchProgram()->withFakeQueueInteractions();
        $job->job->attempts = 2;

        $this->app->call([$job, 'handle']);

        Http::assertNothingSent();
    }

    /**
     * Supplies the exact release files and a small set of trust metadata for the service to verify.
     */
    private function fakeRelease(int $check, int $upload = 204): void
    {
        $hash = str_repeat('a', 64);
        $version = $this->version();
        $source = self::RELEASES."/program-{$version}";
        config(['journal.connection_service.address' => self::SERVICE]);
        config(['journal.connection_service.secrets' => self::SECRETS]);
        $service = self::SERVICE."/programs/{$version}";
        $root = app(Filesystem::class)->json(resource_path('machines/sigstore-root.json'));
        $nextRoot = $root['signed']['version'] + 1;
        $files = [
            'manifest.json' => 'manifest',
            'seal.json' => 'seal',
            'journal-machine-mac-arm' => 'mac arm',
            'journal-machine-mac-intel' => 'mac intel',
            'journal-machine-linux-arm' => 'linux arm',
            'journal-machine-linux-intel' => 'linux intel',
        ];
        $responses = [
            self::TRUST."/{$nextRoot}.root.json" => Http::response('', 404),
            self::TRUST.'/timestamp.json' => Http::response(['signed' => ['meta' => ['snapshot.json' => ['version' => 166]]]]),
            self::TRUST.'/166.snapshot.json' => Http::response(['signed' => ['meta' => ['targets.json' => ['version' => 14]]]]),
            self::TRUST.'/14.targets.json' => Http::response([
                'signed' => ['targets' => ['trusted_root.json' => ['hashes' => ['sha256' => $hash]]]],
            ]),
            self::TRUST."/targets/{$hash}.trusted_root.json" => Http::response('keys'),
            $service.'/check' => Http::response('', $check),
            $service.'/stage' => Http::response('', 204),
        ];

        foreach ($files as $name => $body) {
            $responses[$source.'/'.$name] = Http::response($body);
            $responses[$service.'/'.$name] = Http::response('', $upload);
        }

        foreach (['timestamp.json', '166.snapshot.json', '14.targets.json', "{$hash}.trusted_root.json"] as $name) {
            $responses[$service.'/tuf-'.$name] = Http::response('', 204);
        }

        Http::preventStrayRequests();
        Http::fake($responses);
    }

    /**
     * Lets the fake client authenticate to connections without reading a journal secret.
     */
    private function fakeSecret(): MockInterface
    {
        $files = $this->partialMock(Filesystem::class);
        $files->shouldReceive('exists')->with(self::SECRETS.'/to-service')->once()->andReturnTrue();
        $files->shouldReceive('get')->with(self::SECRETS.'/to-service')->once()->andReturn(str_repeat('b', 64));

        return $files;
    }

    /**
     * Supplies the files connections claims to have kept.
     */
    private function fakeStoredFiles(string $changed = ''): MockInterface
    {
        $files = $this->fakeSecret();
        $version = $this->version();
        $bodies = [
            'manifest.json' => 'manifest',
            'seal.json' => 'seal',
            'journal-machine-mac-arm' => 'mac arm',
            'journal-machine-mac-intel' => 'mac intel',
            'journal-machine-linux-arm' => 'linux arm',
            'journal-machine-linux-intel' => 'linux intel',
        ];

        foreach ($bodies as $name => $body) {
            $path = ProgramDownload::FOLDER."/{$version}/{$name}";
            $files->shouldReceive('isFile')->with($path)->andReturnTrue();
            $files->shouldReceive('size')->with($path)->andReturn(strlen($body));
            $files->shouldReceive('hash')->with($path, 'sha256')->andReturn(hash('sha256', $name === $changed ? 'changed' : $body));
        }

        return $files;
    }

    /**
     * The release number shipped in this checkout.
     */
    private function version(): string
    {
        return app(ProgramDownload::class)->version();
    }
}

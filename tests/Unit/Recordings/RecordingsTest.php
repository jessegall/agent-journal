<?php

declare(strict_types=1);

namespace Tests\Unit\Recordings;

use App\Agents\Drivers\Contracts\PinnedBuilds;
use App\Files\Enums\Place;
use App\Hosts\HostProtocolRenderer;
use App\Support\Recordings\Enums\StaleReason;
use App\Support\Recordings\Enums\Wire;
use App\Support\Recordings\Exceptions\RecordingMissing;
use App\Support\Recordings\Exceptions\RecordingStale;
use App\Support\Recordings\RecordedCall;
use App\Support\Recordings\RecordedEvent;
use App\Support\Recordings\RecordedProtocolDigest;
use App\Support\Recordings\RecordingManifest;
use App\Support\Recordings\RecordingOpening;
use App\Support\Recordings\Recordings;
use App\Support\Recordings\ScenarioRecording;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Tests\Support\Files\UsesTemporaryPlaces;
use Tests\TestCase;

/**
 * A recorded scenario is read with its exchanges and the calls on each wire; one never recorded fails as missing, and
 * one whose scenario or host protocol file changed since fails as stale, naming the reason.
 */
final class RecordingsTest extends TestCase
{
    use UsesTemporaryPlaces;

    /**
     * A host protocol of two calls: the heartbeat the recording makes and an inventory it never makes.
     */
    private const string PROTOCOL = '{"version":1,"calls":{"notify_heartbeat":{"path":"/host/heartbeat",'
        .'"body":"host_heartbeat"},"notify_inventory":{"path":"/host/inventory","body":"inventory"}},'
        .'"instructions":{},"types":{"host_heartbeat":{"live_processes":"list<string>"},'
        .'"inventory":{"processes":"list<string>"}},"enums":{}}';

    private string $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = $this->placeInTemporaryFolder(Place::Project);
        $this->writeDefinition('{"steps":[]}');
        File::ensureDirectoryExists(dirname("{$this->project}/".HostProtocolRenderer::PROTOCOL_FILE));
        $this->writeProtocol(self::PROTOCOL);
    }

    public function test_a_recorded_scenario_is_read_with_its_exchanges_and_calls(): void
    {
        $this->writeRecording($this->digestOf('{"steps":[]}'), self::PROTOCOL);

        $recording = $this->app->make(Recordings::class)->scenario('claude-code', 'terminal-turn');

        $this->assertSame(
            [['01-host'], [], ['/host/heartbeat']],
            [
                $recording->exchangesOn(Wire::Host),
                $recording->exchangesOn(Wire::Docker),
                array_map(fn (RecordedCall $call) => $call->path, $recording->calls(Wire::Host)),
            ],
        );
    }

    public function test_a_scenario_never_recorded_fails_as_missing(): void
    {
        $this->expectException(RecordingMissing::class);

        $this->app->make(Recordings::class)->scenario('claude-code', 'terminal-turn');
    }

    public function test_a_scenario_changed_since_its_recording_fails_as_stale_naming_why(): void
    {
        $this->writeRecording($this->digestOf('{"steps":["an earlier step"]}'), self::PROTOCOL);

        $this->expectExceptionObject(RecordingStale::of('claude-code/terminal-turn', StaleReason::Scenario));

        $this->app->make(Recordings::class)->scenario('claude-code', 'terminal-turn');
    }

    public function test_a_change_to_a_protocol_part_the_recording_speaks_fails_it_as_stale_naming_why(): void
    {
        $this->writeRecording($this->digestOf('{"steps":[]}'), self::PROTOCOL);
        $this->writeProtocol(str_replace('"live_processes":"list<string>"', '"live_processes":"list<int>"', self::PROTOCOL));

        $this->expectExceptionObject(RecordingStale::of('claude-code/terminal-turn', StaleReason::ProtocolFile));

        $this->app->make(Recordings::class)->scenario('claude-code', 'terminal-turn');
    }

    public function test_a_change_to_a_protocol_part_the_recording_never_speaks_leaves_it_fresh(): void
    {
        $this->writeRecording($this->digestOf('{"steps":[]}'), self::PROTOCOL);
        $this->writeProtocol(str_replace('"processes":"list<string>"', '"processes":"list<int>"', self::PROTOCOL));

        $recording = $this->app->make(Recordings::class)->scenario('claude-code', 'terminal-turn');

        $this->assertSame(['01-host'], $recording->exchangesOn(Wire::Host));
    }

    public function test_an_optional_field_the_recording_never_sends_leaves_it_fresh_even_with_a_new_type(): void
    {
        $this->writeRecording($this->digestOf('{"steps":[]}'), self::PROTOCOL);
        $this->writeProtocol(str_replace(
            '"host_heartbeat":{"live_processes":"list<string>"}',
            '"host_heartbeat":{"live_processes":"list<string>","views":"list<view>?"},"view":{"branch":"string"}',
            self::PROTOCOL,
        ));

        $recording = $this->app->make(Recordings::class)->scenario('claude-code', 'terminal-turn');

        $this->assertSame(['01-host'], $recording->exchangesOn(Wire::Host));
    }

    public function test_a_recording_in_an_older_format_is_refused_before_its_fields_are_read(): void
    {
        $recordings = $this->app->make(Recordings::class);
        $folder = $recordings->folderOf('claude-code', 'terminal-turn');
        $manifest = "{$this->project}/{$folder->relative}/scenario.json";
        File::ensureDirectoryExists(dirname($manifest));
        File::put($manifest, '{"format":2}');

        $this->expectExceptionObject(RecordingStale::of('claude-code/terminal-turn', StaleReason::Format));

        $recordings->scenario('claude-code', 'terminal-turn');
    }

    private function writeDefinition(string $definition): void
    {
        File::ensureDirectoryExists("{$this->project}/".Recordings::SCENARIOS.'/claude-code');
        File::put("{$this->project}/".Recordings::SCENARIOS.'/claude-code/terminal-turn.json', $definition);
    }

    private function digestOf(string $definition): string
    {
        return hash('sha256', $definition);
    }

    /**
     * The scenario's recording for the pinned build, made from a definition and a host protocol file of the digests:
     * one host exchange of one heartbeat.
     */
    private function writeProtocol(string $protocol): void
    {
        File::put("{$this->project}/".HostProtocolRenderer::PROTOCOL_FILE, $protocol);
    }

    /**
     * Writes the recording, stamped with the protocol parts it speaks in the protocol given.
     */
    private function writeRecording(string $definitionDigest, string $protocol): void
    {
        $build = $this->app->make(PinnedBuilds::class)->versionOf('claude-code');
        $folder = "{$this->project}/".Recordings::FOLDER."/claude-code/{$build}/terminal-turn";
        $request = Request::create('/host/heartbeat', 'POST', content: '{"live_processes":[]}');
        $heartbeat = RecordedCall::askedBy($request);
        $fixture = [
            'opening' => RecordingOpening::ofCalls(Wire::Host, '01-host'),
            'events' => [RecordedEvent::asked(1, $heartbeat)],
            'exit_code' => null,
        ];

        $spoken = RecordedProtocolDigest::digestAgainst(
            (array) json_decode($protocol, true),
            ScenarioRecording::of(
                RecordingManifest::fromFile(self::unstamped()),
                ['01-host' => (array) json_decode((string) json_encode($fixture), true)],
            )->exchanges(),
        );
        $manifest = RecordingManifest::of($definitionDigest, 'claude-code', $build, $spoken, '2026-11-27T08:00:00Z', ['01-host']);

        File::ensureDirectoryExists("{$folder}/exchanges/01-host");
        File::put("{$folder}/scenario.json", (string) json_encode($manifest));
        File::put("{$folder}/exchanges/01-host/exchange.json", (string) json_encode($fixture));
    }

    /**
     * The fields of a manifest whose stamp is not made yet, to read the exchanges it will be stamped with.
     *
     * @return array<string, mixed>
     */
    private static function unstamped(): array
    {
        return RecordingManifest::of('', 'claude-code', '0', '', '2026-11-27T08:00:00Z', ['01-host'])->jsonSerialize();
    }
}

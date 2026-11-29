<?php

declare(strict_types=1);

namespace Tests\Unit\Recordings;

use App\Agents\ContainerManifest;
use App\Agents\SecurityOptions;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Enums\RestartPolicy;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessType;
use App\Support\HelperMounts;
use App\Support\Recordings\Enums\Wire;
use App\Support\Recordings\Exceptions\RecordingBreaksProtocol;
use App\Support\Recordings\RecordedCall;
use App\Support\Recordings\RecordedEvent;
use App\Support\Recordings\RecordedProtocol;
use App\Support\Recordings\RecordingManifest;
use App\Support\Recordings\RecordingOpening;
use App\Support\Recordings\ScenarioRecording;
use App\Values\ExecutionBudgets;
use App\Values\HostProcessPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\Support\Agents\TestWorkspaces;
use Tests\Support\Hosts\TestHost;
use Tests\TestCase;

/**
 * A recording is judged by the generated readers alone: a contained plan naming the host, a payload missing a field
 * and a refused answer without its reason each refuse it, and the coverage names what no recording holds yet.
 */
final class RecordedProtocolTest extends TestCase
{
    public function test_a_contained_plan_naming_a_host_name_refuses_the_recording(): void
    {
        $plan = $this->containedPlan(['JOURNAL_URL={host:JOURNAL_URL}']);
        $recording = $this->recordingOf([$this->claimed([$this->instruction('open_container', $plan)])]);

        $this->expectException(RecordingBreaksProtocol::class);
        $this->expectExceptionMessage('{host:JOURNAL_URL}');

        $this->app->make(RecordedProtocol::class)->assertKept($recording);
    }

    public function test_a_payload_missing_a_field_refuses_the_recording(): void
    {
        $recording = $this->recordingOf([$this->claimed([$this->instruction('resize', ['columns' => 80])])]);

        $this->expectException(RecordingBreaksProtocol::class);
        $this->expectExceptionMessage('rows');

        $this->app->make(RecordedProtocol::class)->assertKept($recording);
    }

    public function test_a_refused_answer_without_its_reason_refuses_the_recording(): void
    {
        $answer = ['instruction_id' => 'o-1', 'status' => 'refused', 'refusal' => 'unsafe'];
        $request = Request::create('/host/instructions/o-1', 'POST', content: (string) json_encode($answer));
        $recording = $this->recordingOf([RecordedEvent::asked(1, RecordedCall::askedBy($request))]);

        $this->expectException(RecordingBreaksProtocol::class);
        $this->expectExceptionMessage('reason');

        $this->app->make(RecordedProtocol::class)->assertKept($recording);
    }

    public function test_the_coverage_names_an_instruction_type_no_recording_holds(): void
    {
        $recording = $this->recordingOf([$this->claimed([$this->instruction('snapshot', [])])]);

        $coverage = $this->app->make(RecordedProtocol::class)->coverage([$recording]);

        $this->assertSame(
            [false, true],
            [
                in_array(HostInstructionType::Snapshot, $coverage->instructionTypes, true),
                in_array(HostInstructionType::Resize, $coverage->instructionTypes, true),
            ],
        );
    }

    public function test_a_relay_claim_counts_toward_relay_coverage(): void
    {
        $request = Request::create('/host/instructions/claim?wait=10', 'POST');
        $recording = $this->recordingOf([RecordedEvent::asked(1, RecordedCall::askedBy($request))], 'connected');
        $protocol = $this->app->make(RecordedProtocol::class);

        $protocol->assertKept($recording);

        $this->assertNotContains('claim_instruction', $protocol->coverage([$recording])->relayRoutes);
    }

    public function test_a_recorded_relay_claim_rejects_an_unknown_query_field(): void
    {
        $request = Request::create('/host/instructions/claim?unexpected=10', 'POST');
        $recording = $this->recordingOf([RecordedEvent::asked(1, RecordedCall::askedBy($request))], 'connected');

        $this->expectException(RecordingBreaksProtocol::class);
        $this->expectExceptionMessage('unexpected');
        $this->app->make(RecordedProtocol::class)->assertKept($recording);
    }

    /**
     * @param  list<RecordedEvent>  $events
     */
    private function recordingOf(array $events, string $driver = 'claude-code'): ScenarioRecording
    {
        $manifest = RecordingManifest::of('scenario', $driver, '2.1.332', 'programs', '2026-11-27', ['01-host']);

        return ScenarioRecording::of($manifest, ['01-host' => [
            'opening' => RecordingOpening::ofCalls(Wire::Host, '01-host')->jsonSerialize(),
            'events' => array_map(
                fn (RecordedEvent $event) => json_decode((string) json_encode($event), true),
                $events,
            ),
            'exit_code' => null,
        ]]);
    }

    /**
     * @param  list<array<string, mixed>>  $instructions
     */
    private function claimed(array $instructions): RecordedEvent
    {
        $claim = ['instructions' => $instructions, 'idle_window_seconds' => 60, 'now' => '2026-11-27T08:00:00Z'];
        $request = Request::create('/host/instructions/claim', 'POST');

        $answer = RecordedCall::answeredWith(new Response((string) json_encode($claim)), $request);

        return RecordedEvent::answered(1, $answer);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function instruction(string $type, array $payload): array
    {
        return [
            'id' => '00000000000000000000000001',
            'sequence' => 1,
            'type' => $type,
            'process_id' => '00000000000000000000000002',
            'payload' => (string) json_encode($payload),
            'expires_at' => '2026-11-27T08:01:00Z',
            'signature' => 'signed',
        ];
    }

    /**
     * A contained terminal plan with the environment.
     *
     * @param  list<string>  $environment
     * @return array<string, mixed>
     */
    private function containedPlan(array $environment): array
    {
        $manifest = ContainerManifest::make(
            TestHost::IMAGE,
            'journal-net-test',
            [HelperMounts::local()->workspaceMount(base_path('storage/framework'), TestWorkspaces::direct())],
            ExecutionBudgets::defaults(),
            HelperMounts::local(),
            SecurityOptions::none(),
            true,
        );
        $plan = new HostProcessPlan(
            HostProcessPurpose::AgentTerminal,
            HostProcessType::Terminal,
            RestartPolicy::Never,
            ['claude'],
            $environment,
            '/workspace',
            $manifest,
        );

        return $plan->payload()->toArray();
    }
}

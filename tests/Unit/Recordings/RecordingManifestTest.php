<?php

declare(strict_types=1);

namespace Tests\Unit\Recordings;

use App\Hosts\Protocol\HostProtocolVersion;
use App\Support\Recordings\Enums\StaleReason;
use App\Support\Recordings\RecordingManifest;
use Tests\TestCase;

/**
 * A recording is stale for the first of its reasons that holds: another format, an older host protocol, a changed
 * scenario, or a changed host protocol file; the programs that run it are no reason.
 */
final class RecordingManifestTest extends TestCase
{
    public function test_each_reason_makes_a_recording_stale_and_a_fresh_one_has_none(): void
    {
        $manifest = RecordingManifest::of('scenario-1', 'claude-code', '2.1.332', 'protocol-1', '2026-11-27', [
            '01-terminal',
        ]);
        $written = $manifest->jsonSerialize();
        $older = RecordingManifest::fromFile([...$written, 'protocol' => HostProtocolVersion::CURRENT - 1]);
        $otherFormat = RecordingManifest::fromFile([...$written, 'format' => RecordingManifest::FORMAT - 1]);

        $this->assertSame(
            [null, StaleReason::Scenario, StaleReason::ProtocolFile, StaleReason::Protocol, StaleReason::Format],
            [
                $manifest->staleReasonFor('scenario-1', 'protocol-1'),
                $manifest->staleReasonFor('scenario-2', 'protocol-1'),
                $manifest->staleReasonFor('scenario-1', 'protocol-2'),
                $older->staleReasonFor('scenario-1', 'protocol-1'),
                $otherFormat->staleReasonFor('scenario-1', 'protocol-1'),
            ],
        );
    }
}

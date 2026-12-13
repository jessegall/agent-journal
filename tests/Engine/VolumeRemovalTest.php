<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\DockerService;
use App\Engine\Docker\Dtos\VolumeRemoval;
use App\Engine\Docker\Exceptions\VolumeRefused;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

#[EngineTest(VolumeRemoval::class)]
final class VolumeRemovalTest extends EngineTestCase
{
    /**
     * What the real Docker sent for one volume, with fake ids.
     */
    private const string VOLUME = '{"CreatedAt":"2026-12-09T09:24:16Z","Driver":"local","Labels":{"journal.installation":"01ja","journal.purpose":"restore-test"},"Mountpoint":"/var/lib/docker/volumes/journal-01ja/_data","Name":"journal-01ja","Options":null,"Scope":"local"}';

    public function test_the_volume_the_journal_made_is_deleted(): void
    {
        Http::fake([
            'docker/volumes/journal-01ja' => Http::sequence()->push(self::VOLUME)->push('', 204),
        ]);

        $this->app->make(DockerService::class)->removeVolume($this->removalOf('2026-12-09T09:24:16Z'));

        Http::assertSent(static fn (Request $request): bool => $request->method() === 'DELETE');
    }

    public function test_a_volume_of_that_name_made_again_by_someone_else_is_left(): void
    {
        Http::fake(['docker/volumes/journal-01ja' => Http::response(self::VOLUME)]);

        $this->expectException(VolumeRefused::class);

        try {
            $this->app->make(DockerService::class)->removeVolume($this->removalOf('2026-12-10T08:00:00Z'));
        } finally {
            Http::assertNotSent(static fn (Request $request): bool => $request->method() === 'DELETE');
        }
    }

    public function test_a_volume_that_is_gone_counts_as_deleted(): void
    {
        Http::fake(['docker/volumes/journal-01ja' => Http::response('{"message":"get journal-01ja: no such volume"}', 404)]);

        $this->app->make(DockerService::class)->removeVolume($this->removalOf('2026-12-09T09:24:16Z'));

        Http::assertNotSent(static fn (Request $request): bool => $request->method() === 'DELETE');
    }

    /**
     * The removal of the volume as the journal saw it when it made it at that time.
     */
    private function removalOf(string $createdAt): VolumeRemoval
    {
        $labels = [
            'journal.installation' => '01ja',
            'journal.purpose' => 'restore-test',
        ];

        $volume = VolumeInspectionData::from([
            'name' => 'journal-01ja',
            'createdAt' => $createdAt,
            'labels' => $labels,
        ]);

        return VolumeRemoval::from(['volume' => $volume]);
    }
}

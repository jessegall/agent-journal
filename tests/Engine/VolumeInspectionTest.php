<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\DockerClient;
use App\Engine\Docker\DockerService;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

#[EngineTest(VolumeInspection::class)]
final class VolumeInspectionTest extends EngineTestCase
{
    /**
     * What the real Docker sent for one volume, with fake ids.
     */
    private const string RESPONSE = '{"Volumes":[{"CreatedAt":"2026-12-09T09:24:16Z","Driver":"local","Labels":{"journal.installation":"01ja","journal.storage":"01jb"},"Mountpoint":"/var/lib/docker/volumes/journal-01ja/_data","Name":"journal-01ja","Options":null,"Scope":"local"}],"Warnings":null}';

    public function test_only_the_volumes_of_the_installation_are_requested(): void
    {
        Http::fake(['docker/volumes*' => Http::response(self::RESPONSE)]);

        $volumes = $this->app->make(DockerClient::class)->listVolumes('01ja');

        $this->assertSame(['journal-01ja'], array_column($volumes, 'name'));
        $this->assertTrue($volumes[0]->hasLabels(['journal.storage' => '01jb']));
        $this->assertFalse($volumes[0]->hasLabels(['journal.storage' => '01jc']));

        Http::assertSent(static fn (Request $request): bool => $request['filters'] === '{"label":["journal.installation=01ja"]}');
    }

    public function test_a_volume_that_was_there_already_is_given_with_its_labels(): void
    {
        $reservation = VolumeReservation::of('01ja', '01jb', '01jc', VolumePurpose::DiskProbe->value);
        $labels = json_encode($reservation->labels(), JSON_THROW_ON_ERROR);

        $held = '{"CreatedAt":"2026-12-09T09:24:16Z","Driver":"local","Labels":'.$labels.',"Name":"'.$reservation->name().'"}';
        $created = str_replace($labels, 'null', $held);

        Http::fake([
            'docker/volumes/create' => Http::response($created, 201),
            "docker/volumes/{$reservation->name()}" => Http::response($held),
        ]);

        $volume = $this->app->make(DockerService::class)->ensureVolume($reservation);

        $this->assertTrue($volume->hasLabels($reservation->labels()));
    }

    public function test_a_volume_made_without_labels_has_none(): void
    {
        $unlabelled = str_replace('{"journal.installation":"01ja","journal.storage":"01jb"}', 'null', self::RESPONSE);

        Http::fake(['docker/volumes*' => Http::response($unlabelled)]);

        $volumes = $this->app->make(DockerClient::class)->listVolumes('01ja');

        $this->assertSame([], $volumes[0]->labels);
    }

    public function test_a_docker_without_volumes_gives_none(): void
    {
        Http::fake(['docker/volumes*' => Http::response('{"Volumes":null,"Warnings":null}')]);

        $this->assertSame([], $this->app->make(DockerClient::class)->listVolumes('01ja'));
    }
}

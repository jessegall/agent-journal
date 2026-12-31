<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\ClaimPlayingFile\ClaimPlayingFileCommand;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClaimPlayingFileCommand::class)]
final class ClaimPlayingFileTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    public function test_one_writer_gets_a_waiting_file(): void
    {
        Storage::fake('artifacts');

        [$user, $id] = $this->playableDesign();

        Queue::fake();

        $this->askToPlay($user, $id);

        $versionId = ArtifactPlaying::query()->sole()->version_id;
        $claimId = (string) Str::ulid();

        $this->assertTrue($this->dispatch(new ClaimPlayingFileCommand($versionId, $claimId)));
        $this->assertFalse($this->dispatch(new ClaimPlayingFileCommand($versionId, (string) Str::ulid())));
        $this->assertSame($claimId, ArtifactPlaying::query()->sole()->claim_id->get());
    }
}

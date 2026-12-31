<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\ClaimPlayingFile\ClaimPlayingFileCommand;
use Domain\Artifacts\Commands\RecordPlayingFile\RecordPlayingFileCommand;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordPlayingFileCommand::class)]
final class RecordPlayingFileTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    public function test_only_the_writer_that_holds_the_file_records_it(): void
    {
        Storage::fake('artifacts');

        [$user, $id] = $this->playableDesign();

        Queue::fake();

        $this->askToPlay($user, $id);

        $playing = ArtifactPlaying::query()->sole();
        $claimId = (string) Str::ulid();
        $outcome = new ScreenOutcome($playing->id, 3, reason: new Some('file_too_large'));

        $this->dispatch(new ClaimPlayingFileCommand($playing->version_id, $claimId));
        $this->dispatch(new RecordPlayingFileCommand($playing->version_id, (string) Str::ulid(), $outcome, 'a'));

        $this->assertSame(ScreenState::Writing, ArtifactPlaying::query()->sole()->state);

        $this->dispatch(new RecordPlayingFileCommand($playing->version_id, $claimId, $outcome, 'a'));

        $recorded = ArtifactPlaying::query()->sole();

        $this->assertSame(ScreenState::NotShown, $recorded->state);
        $this->assertSame('file_too_large', $recorded->reason->get());
    }
}

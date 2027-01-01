<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\AskToPlay\AskToPlayCommand;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\MakePlayingFile;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Models\ArtifactPlayTicket;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(AskToPlayCommand::class)]
final class AskToPlayTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_the_first_press_has_the_file_made_once_and_the_next_one_gets_a_ticket_kept_only_as_a_digest(): void
    {
        [$user, $id] = $this->playableDesign();
        $queued = Queue::fake();

        $this->assertTrue($this->askToPlay($user, $id)->ticket->isEmpty());
        $this->assertTrue($this->askToPlay($user, $id)->ticket->isEmpty());

        $queued->assertPushedTimes(MakePlayingFile::class, 1);

        $this->app->call([new MakePlayingFile(ArtifactPlaying::query()->firstOrFail()->version_id), 'handle']);

        $ticket = $this->askToPlay($user, $id)->ticket->get();
        $kept = ArtifactPlayTicket::query()->sole();

        $this->assertSame(hash('sha256', $ticket), $kept->digest);
        $this->assertSame([self::JOURNAL, self::DOOR], [$kept->journal_origin, $kept->door_origin]);
        $this->assertStringNotContainsString($ticket, json_encode($kept->getAttributes(), JSON_THROW_ON_ERROR));
    }

    public function test_an_agent_cannot_play(): void
    {
        [, $id] = $this->playableDesign();

        $this->expectException(LinkRefused::class);

        $this->askToPlay($this->agentActor(), $id);
    }

    public function test_a_file_that_a_lost_worker_left_is_asked_for_again(): void
    {
        [$user, $id] = $this->playableDesign();
        $queued = Queue::fake();

        $this->askToPlay($user, $id);

        $this->travel(4)->minutes();

        $this->askToPlay($user, $id);

        $queued->assertPushedTimes(MakePlayingFile::class, 2);
        $this->assertSame(ScreenState::Waiting, ArtifactPlaying::query()->sole()->state);
    }

    #[WritesRecords('a file made by an older writer')]
    public function test_a_new_writer_detaches_the_old_playing_file(): void
    {
        [$user, $id] = $this->playableDesign();
        Queue::fake();
        $this->askToPlay($user, $id);
        $playing = ArtifactPlaying::query()->sole();
        $this->app->call([new MakePlayingFile($playing->version_id), 'handle']);
        $playing->refresh();
        $digest = $playing->file_digest->get();
        $playing->rules = 'older writer';
        $playing->save();

        $this->askToPlay($user, $id);

        $this->assertFalse(ArtifactFile::query()->where('version_id', $playing->version_id)
            ->where('digest', $digest)->exists());
    }

    #[WritesRecords('a playing file made by an older writer')]
    public function test_a_shared_playing_file_survives_the_old_allocation_being_swept(): void
    {
        [$user, $id] = $this->playableDesign();
        [, $otherId] = $this->playableDesign();
        $this->actingAs($user);
        Queue::fake();
        $this->askToPlay($user, $id);
        $playing = ArtifactPlaying::query()->sole();
        $this->app->call([new MakePlayingFile($playing->version_id), 'handle']);
        $playing->refresh();
        $digest = $playing->file_digest->get();
        $other = Artifact::query()->findOrFail($otherId)->versionNumbered(1)->get();
        ArtifactFile::finished($other->actor_id, $digest, (int) $playing->file_size, new Some($other));
        $playing->rules = 'older writer';
        $playing->save();

        $this->askToPlay($user, $id);
        $this->travel(61)->minutes();
        $this->app->call([new SweepArtifactFiles(), 'handle']);

        $this->assertDatabaseHas('artifact_files', ['version_id' => $other->id, 'digest' => $digest]);
        $this->assertNotSame('', $this->app->make(ArtifactDisk::class)->read($digest));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Artifacts\Commands\ClaimStillScreens\ClaimStillScreensCommand;
use Domain\Artifacts\Commands\RecordStillScreens\RecordStillScreensCommand;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordStillScreensCommand::class)]
final class RecordStillScreensTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Queue::fake([MakeStillScreens::class]);
    }

    public function test_ten_outcomes_read_the_claimed_screens_as_often_as_one(): void
    {
        $first = $this->agentActor();
        $second = $this->agentActor();
        $one = $this->claimedScreens($first, 1);
        $ten = $this->claimedScreens($second, 10);

        $forOne = $this->readsWhileRecording($first, $one);

        $this->assertCount(10, $ten);
        $this->assertSame($forOne, $this->readsWhileRecording($second, $ten));
        $this->assertSame([ScreenState::Shown], $this->statesOf($ten));
        $this->assertSame(10, ArtifactFile::query()->where('version_id', $ten->firstOrFail()->version_id)
            ->where('type', ArtifactFileType::Finished)
            ->count());
    }

    public function test_a_claim_that_was_lost_records_nothing(): void
    {
        $agent = $this->agentActor();
        $screens = $this->claimedScreens($agent, 2);

        $this->dispatch($this->recordOf($agent, $screens, (string) Str::ulid()));

        $this->assertSame([ScreenState::Writing], $this->statesOf($screens));
    }

    /**
     * The screens of an artifact just published, claimed by one writer.
     *
     * @param  Actor  $agent
     * @param  int  $count
     * @return Collection<int, ArtifactScreen>
     */
    private function claimedScreens(Actor $agent, int $count): Collection
    {
        $artifact = $this->artifactOf($agent);
        $names = array_map(static fn (int $number): string => "screen{$number}", range(1, $count));

        $screens = array_map(static fn (string $name): array => [
            'path' => "screens/{$name}.html",
            'text' => "<h1>{$name}</h1>",
        ], $names);

        $this->publish($agent, $artifact->id, 0, [$this->index(...$names), ...$screens]);

        $claimId = (string) Str::ulid();

        $this->dispatch(new ClaimStillScreensCommand($agent->actorId(), $claimId));

        return ArtifactScreen::query()->claimedBy($claimId)->get();
    }

    /**
     * How often the screens are read while what came of them is recorded.
     *
     * @param  Actor  $agent
     * @param  Collection<int, ArtifactScreen>  $screens
     * @return int
     */
    private function readsWhileRecording(Actor $agent, Collection $screens): int
    {
        $record = $this->recordOf($agent, $screens, $screens->firstOrFail()->claim_id->get());
        $queries = $this->queriesOn('artifact_screens', fn () => $this->dispatch($record));

        return count(array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select')));
    }

    /**
     * @param  Actor  $agent
     * @param  Collection<int, ArtifactScreen>  $screens
     * @param  string  $claimId
     * @return RecordStillScreensCommand
     */
    private function recordOf(Actor $agent, Collection $screens, string $claimId): RecordStillScreensCommand
    {
        $digest = hash('sha256', 'a finished screen');

        $outcomes = $screens->map(static fn (ArtifactScreen $screen): ScreenOutcome => new ScreenOutcome(
            $screen->id,
            1,
            fileSize: 10,
            fileDigest: new Some($digest),
        ));

        return new RecordStillScreensCommand(
            $agent->actorId(),
            $claimId,
            $screens->firstOrFail()->version_id,
            $outcomes->all(),
            '1',
        );
    }

    /**
     * @param  Collection<int, ArtifactScreen>  $screens
     * @return list<ScreenState>
     */
    private function statesOf(Collection $screens): array
    {
        return ArtifactScreen::query()->whereKey($screens->pluck('id')->all())->pluck('state')->unique()->values()->all();
    }
}

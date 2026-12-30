<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Events\RecordShareEnded;
use App\Engine\Records\Models\RecordShare;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareRecordWithOnlyCommand::class)]
final class ShareRecordWithOnlyTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsDocuments;

    public function test_a_share_that_stays_is_kept_and_one_that_is_left_out_ends(): void
    {
        $user = $this->actor();
        $record = $this->asActor($user, fn (): string => "document:{$this->document()->id}");

        [$left, $kept, $added] = array_map(
            fn (): string => Audience::ofActor($this->agentActor()->actorId())->toText(),
            range(1, 3),
        );

        $this->asActor($user, fn () => $this->dispatch(new ShareRecordWithOnlyCommand($record, [$left, $kept])));

        $keptId = $this->shares()[$kept];

        $this->asActor($user, fn () => $this->dispatch(new ShareRecordWithOnlyCommand($record, [$kept, $added])));

        $this->assertSame([$kept, $added], array_keys($this->shares()));
        $this->assertSame($keptId, $this->shares()[$kept]);
    }

    public function test_shares_that_are_left_out_end_together(): void
    {
        $user = $this->actor();
        $record = $this->asActor($user, fn (): string => "document:{$this->document()->id}");

        $audiences = array_map(
            fn (): string => Audience::ofActor($this->agentActor()->actorId())->toText(),
            range(1, 4),
        );

        $this->asActor($user, fn () => $this->dispatch(new ShareRecordWithOnlyCommand($record, $audiences)));

        $this->recordEvents();

        $command = new ShareRecordWithOnlyCommand($record, []);

        $queries = $this->asActor(
            $user,
            fn (): array => $this->queriesOn('record_shares', fn (): mixed => $this->dispatch($command)),
        );

        $deletes = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'delete'));

        $this->assertCount(1, $deletes);
        $this->assertSame([], $this->shares());

        $this->assertRaised(
            RecordShareEnded::class,
            static fn (RecordShareEnded $event): bool => $event->audiences === $audiences,
        );
    }

    /**
     * The id of each share, by with whom it is.
     *
     * @return array<string, string>
     */
    private function shares(): array
    {
        return RecordShare::query()->orderBy('id')->get()
            ->mapWithKeys(static fn (RecordShare $share): array => [$share->audience()->toText() => $share->id])
            ->all();
    }
}

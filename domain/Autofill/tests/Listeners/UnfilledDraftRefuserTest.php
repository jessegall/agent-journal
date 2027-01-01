<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\QueryLimit;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\UpdateDraft\UpdateDraftCommand;
use Domain\Autofill\Listeners\UnfilledDraftRefuser;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UnfilledDraftRefuser::class)]
final class UnfilledDraftRefuserTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_a_run_that_ends_refuses_the_drafts_it_left_and_not_a_later_one(): void
    {
        $actor = $this->actor();
        $left = $this->waitingDraft();
        $elsewhere = $this->draftOfAnother();

        $this->travel(1)->minutes();

        $run = $this->workInRun($actor, $left->inboxId->get());

        $this->travel(1)->minutes();

        $later = $this->waitingDraft();

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertDatabaseHas('drafts', [
            'id' => $left->id,
            'status' => DialogDraftStatus::Refused,
        ]);

        $this->assertDatabaseHas('drafts', [
            'id' => $elsewhere->id,
            'status' => DialogDraftStatus::Waiting,
        ]);

        $this->assertDatabaseHas('drafts', [
            'id' => $later->id,
            'status' => DialogDraftStatus::Waiting,
        ]);
    }

    public function test_more_drafts_than_one_query_reads_are_all_refused(): void
    {
        $actor = $this->actor();
        $left = $this->waitingDraft();
        $filled = $this->waitingDraft();
        $elsewhere = $this->draftOfAnother();

        $this->keepAsFilled($filled->id);
        $this->copyDraft($left->id, QueryLimit::RECORD_LIMIT);

        $this->travel(1)->minutes();

        $run = $this->workInRun($actor, $left->inboxId->get());

        $this->travel(1)->minutes();

        $later = $this->waitingDraft();
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $refused = $this->draftsRefusedFor(new DriverRunEnded($run->id, $actor->actorId(), $run->subject));

        $this->assertCount(QueryLimit::RECORD_LIMIT + 1, array_unique($refused));
        $this->assertContains($left->id, $refused);
        $this->assertEmpty(array_intersect([$filled->id, $elsewhere->id, $later->id], $refused));
    }

    /**
     * The drafts the listener sends on to be refused, without refusing each of so many.
     *
     * @return list<string>
     */
    private function draftsRefusedFor(DriverRunEnded $event): array
    {
        $refused = [];
        $commands = $this->mock(CommandBus::class);
        $commands->shouldReceive('dispatch')->andReturnUsing(static function (UpdateDraftCommand $command) use (&$refused): void {
            $refused[] = $command->draftId;
        });

        new UnfilledDraftRefuser($commands, $this->app->make(DriverRunStore::class))->handle($event);

        return $refused;
    }

    /**
     * Writes so many more drafts like this one.
     */
    #[WritesRecords('more waiting drafts than a test has time to make')]
    private function copyDraft(string $draftId, int $count): void
    {
        $draft = (array) DB::table('drafts')->where('id', $draftId)->first();

        DB::table('drafts')->insert(array_map(
            static fn (): array => [...$draft, 'id' => strtolower((string) Str::ulid())],
            range(1, $count),
        ));
    }

    /**
     * Keeps the draft as one that was filled.
     */
    #[WritesRecords('a filled draft without the drafter that fills it')]
    private function keepAsFilled(string $draftId): void
    {
        DB::table('drafts')->where('id', $draftId)->update(['status' => DialogDraftStatus::Filled->value]);
    }
}

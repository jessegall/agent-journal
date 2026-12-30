<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingRecordFilters;
use App\Enums\Icon;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Fixtures\DockCards\BookmarkEvent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

/**
 * What waits for a user comes from every domain that has such records, in the order in which it began to wait.
 */
#[TestSubject(WaitingRecordReader::class)]
final class WaitingRecordReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsBookmarks;

    public function test_the_records_of_every_domain_come_together_the_longest_waiting_first(): void
    {
        $user = $this->actor();

        $this->bookmark('Which shelf?');
        $this->travel(1)->minutes();
        $this->awaitingPlanOf($this->agentActor(), 'Move the shelves');
        $this->travel(1)->minutes();

        $this->bookmark('Which colour?');
        $this->bookmark('Stock list');

        $this->assertSame(['Which shelf?', 'Move the shelves', 'Which colour?'], $this->titlesFor($user));
    }

    public function test_a_plan_no_chat_shows_waits_with_its_address_and_who_asks_until_it_is_approved(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $plan = $this->awaitingPlanOf($agent, 'Move the shelves');
        $waiting = $this->reader()->findMany(WaitingRecordFilters::for($user))[0];

        $this->assertTrue($waiting->record->equals(RecordReference::to(Plan::class, $plan->id)));
        $this->assertSame(route('plans.show', $plan->id), $waiting->address);
        $this->assertSame(Icon::Flag, $waiting->icon);
        $this->assertSame($agent->actorId(), $waiting->askerActorId->get());
        $this->assertTrue($waiting->place->isEmpty());

        $this->dispatch(new UpdatePlanCommand($plan->id, UpdatePlanData::fromPlanStatus(PlanStatus::Approved)));

        $this->assertSame([], $this->titlesFor($user));
    }

    public function test_nothing_waits_for_another_user_or_for_an_agent(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->bookmark('Which shelf?');
        $this->awaitingPlanOf($agent, 'Move the shelves');

        $this->assertCount(2, $this->titlesFor($user));
        $this->assertSame([], $this->titlesFor($this->newActor()));
        $this->assertSame([], $this->titlesFor($agent));
    }

    public function test_the_filters_keep_the_records_of_some_models_and_the_first_of_many(): void
    {
        $user = $this->actor();

        foreach (['One?', 'Two?', 'Three?'] as $title) {
            $this->bookmark($title);

            $this->travel(1)->minutes();
        }

        $this->awaitingPlanOf($this->agentActor(), 'Move the shelves');

        $filters = WaitingRecordFilters::for($user);

        $this->assertSame(['Move the shelves'], $this->titlesIn($filters->ofTypes(Plan::class)));
        $this->assertSame(['One?', 'Two?'], $this->titlesIn($filters->limit(2)));
    }

    public function test_a_query_for_each_model_finds_them_however_many_there_are(): void
    {
        $user = $this->actor();
        $first = $this->bookmark('One?');

        // The first read also looks up what the journal remembers for the rest of a request.
        $this->titlesFor($user);

        $one = $this->tablesAskedBy(fn (): array => $this->titlesFor($user));

        $records = [RecordReference::to(Bookmark::class, $first->id)];

        for ($number = 2; $number <= 20; $number++) {
            $records[] = RecordReference::to(Bookmark::class, $this->bookmark("Number {$number}?")->id);
        }

        $many = $this->tablesAskedBy(fn (): array => $this->titlesFor($user));
        $amongMany = $this->tablesAskedBy(fn (): array => $this->reader()->waitingAmong($records));

        $this->assertSame($one, $many);
        $this->assertCount(20, $this->reader()->waitingAmong($records));
        $this->assertSame(['fixture_bookmarks'], $amongMany);
    }

    public function test_the_askers_are_kept_before_the_limit_is(): void
    {
        $user = $this->actor();
        $other = $this->agentActor();
        $asked = $this->agentActor();

        foreach (['One', 'Two', 'Three'] as $title) {
            $this->awaitingPlanOf($other, $title);

            $this->travel(1)->minutes();
        }

        $this->awaitingPlanOf($asked, 'Mine');

        $filters = WaitingRecordFilters::for($user)->limit(2);

        $this->assertSame(['One', 'Two'], $this->titlesIn($filters));
        $this->assertSame(['Mine'], $this->titlesIn($filters->askedBy($asked->actorId())));
        $this->assertSame(['One', 'Two'], $this->titlesIn($filters->askedBy($asked->actorId(), $other->actorId())));
    }

    public function test_a_question_is_read_for_its_asker_alone_and_a_record_without_one_for_nobody(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $data = CreateQuestionData::new('Which database?', 'Or SQLite.');

        $this->asActor($agent, fn () => $this->dispatch(new CreateQuestionCommand($data)));

        $this->bookmark('Which shelf?');

        $filters = WaitingRecordFilters::for($user);

        $this->assertSame(['Which database?'], $this->titlesIn($filters->askedBy($agent->actorId())));
        $this->assertSame([], $this->titlesIn($filters->askedBy($user->actorId())));
    }

    public function test_the_askers_add_no_query_and_an_empty_list_of_them_asks_none(): void
    {
        $user = $this->actor();
        $filters = WaitingRecordFilters::for($user);

        $this->bookmark('Which shelf?');

        $this->titlesIn($filters);

        $everyone = $this->tablesAskedBy(fn (): array => $this->titlesIn($filters));
        $some = $this->tablesAskedBy(fn (): array => $this->titlesIn($filters->askedBy($user->actorId())));

        $this->assertSame($everyone, $some);
        $this->assertSame([], $this->tablesAskedBy(fn (): array => $this->titlesIn($filters->askedBy())));
        $this->assertSame([], $this->titlesIn($filters->askedBy()));
    }

    public function test_a_page_that_shows_them_follows_the_events_of_every_source(): void
    {
        $signals = $this->reader()->reloadSignals();

        $this->assertContains(PlanEvent::class, $signals);
        $this->assertContains(BookmarkEvent::class, $signals);
    }

    /**
     * A plan of the agent that waits for approval, docked in no chat.
     */
    private function awaitingPlanOf(Actor $agent, string $title): PlanResource
    {
        return $this->asActor($agent, function () use ($title): PlanResource {
            $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: $title, brief: 'All of it.')));
            $data = UpdatePlanData::fromPlanStatus(PlanStatus::AwaitingApproval);

            return $this->dispatch(new UpdatePlanCommand($plan->id, $data));
        });
    }

    /**
     * The titles of what waits for the actor.
     *
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function titlesFor(Actor $viewer): array
    {
        return $this->titlesIn(WaitingRecordFilters::for($viewer));
    }

    /**
     * The titles of what the filters keep.
     *
     * @param  WaitingRecordFilters  $filters
     * @return list<string>
     */
    private function titlesIn(WaitingRecordFilters $filters): array
    {
        $found = $this->reader()->findMany($filters);

        return array_map(static fn (WaitingRecord $record): string => $record->title, $found);
    }

    /**
     * The reader the journal gives.
     */
    private function reader(): WaitingRecordReader
    {
        return $this->app->make(WaitingRecordReader::class);
    }
}

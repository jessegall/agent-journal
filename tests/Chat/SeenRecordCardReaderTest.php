<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\RecordCardReader;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Support\SeenRecordCardReader;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Integrations\Commands\RefuseIntegrationChange\RefuseIntegrationChangeCommand;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Policies\IntegrationChangePolicy;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\Policies\QuestionPolicy;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SeenRecordCardReader::class)]
final class SeenRecordCardReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RecordsNativeChildren;
    use SeedsChanges;

    public function test_it_gives_the_cards_in_the_order_asked_and_leaves_out_what_has_none(): void
    {
        $change = $this->preparedChange();
        $question = $this->ask('Which database?');
        $gone = new RecordReference(RecordReference::of($question)->type, 'gone');

        $cards = $this->read(
            [RecordReference::of($question), $gone, RecordReference::of($change), RecordReference::of($question)],
            $this->owner,
        );

        $this->assertSame(['Which database?', $change->title], array_column($cards, 'title'));
    }

    public function test_a_user_gets_every_card(): void
    {
        $change = $this->preparedChange();
        $question = $this->ask('Which database?');
        $records = [RecordReference::of($change), RecordReference::of($question)];

        $this->assertCount(2, $this->read($records, $this->newActor()));
    }

    public function test_an_agent_gets_the_cards_the_policy_of_each_record_allows(): void
    {
        $change = $this->preparedChange();
        $asker = $this->agentActor();
        $question = $this->ask('Which database?', $asker);

        $policies = [
            IntegrationChange::class => $this->app->make(IntegrationChangePolicy::class),
            Question::class => $this->app->make(QuestionPolicy::class),
        ];

        foreach ([
            'asker' => $asker,
            'another' => $this->agentActor(),
        ] as $who => $viewer) {
            foreach ([$change, $question] as $record) {
                $allowed = $this->asActor($viewer, fn (): bool => $policies[$record::class]->view($viewer, $record));
                $seen = $this->read([RecordReference::of($record)], $viewer) !== [];

                $this->assertSame($allowed, $seen, $who.' '.$record::class);
            }
        }

        $this->assertCount(1, $this->read([RecordReference::of($question)], $asker));
        $this->assertSame([], $this->read([RecordReference::of($change)], $asker));
    }

    public function test_it_reads_no_further_than_the_first_fifty_references(): void
    {
        $change = $this->preparedChange();
        $type = RecordReference::of($change)->type;

        $records = array_map(
            static fn (int $number): RecordReference => new RecordReference($type, "gone-{$number}"),
            range(1, RecordCardReader::RECORD_LIMIT),
        );

        $records[] = RecordReference::of($change);

        $this->assertSame([], $this->read($records, $this->owner));
    }

    public function test_more_records_of_a_type_take_no_more_queries(): void
    {
        $first = $this->preparedChange();
        $records = [RecordReference::of($first), RecordReference::of($this->ask('One?'))];

        // The first read also looks up once who owns the journal.
        $this->queriesToRead($records);

        $few = $this->queriesToRead($records);

        $this->asActor($this->owner, fn () => $this->dispatch(new RefuseIntegrationChangeCommand($first->id)));

        $this->prepare('Antwerp')->assertHasNoErrors();

        $second = IntegrationChange::query()->waiting()->sole();

        $records = [
            ...$records,
            RecordReference::of($second),
            RecordReference::of($this->ask('Two?')),
            RecordReference::of($this->ask('Three?')),
        ];

        $this->assertSame($few, $this->queriesToRead($records));
    }

    public function test_a_page_listens_for_the_events_of_the_records_it_shows(): void
    {
        $change = $this->preparedChange();
        $question = $this->ask('Which database?');
        $records = [RecordReference::of($change), RecordReference::of($question)];

        $events = implode(' ', $this->app->make(RecordCardReader::class)->eventsOf($records));

        $this->assertStringContainsString($change->id, $events);
        $this->assertStringContainsString($question->id, $events);
    }

    /**
     * The actor of a new agent.
     */
    private function agentActor(): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($this->host()->actorId);
    }

    /**
     * The question asked in the chat, by the agent that prepares changes when no other asks.
     */
    private function ask(string $title, Actor|null $asker = null): Question
    {
        $asker ??= $this->agent;

        $questionId = $this->asActor($asker, function () use ($title, $asker): string {
            $this->workInRun($asker, $this->chatId);

            return $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new($title, 'Or SQLite.')))->id;
        });

        return Question::query()->findOrFail($questionId);
    }

    /**
     * @param  list<RecordReference>  $records
     * @param  Actor  $viewer
     * @return list<RecordCardData>
     */
    private function read(array $records, Actor $viewer): array
    {
        $this->forgetSharedServices();

        return $this->asActor($viewer, fn (): array => $this->app->make(RecordCardReader::class)->read($records, $viewer));
    }

    /**
     * How many queries it takes the owner to read the cards.
     *
     * @param  list<RecordReference>  $records
     * @return int
     */
    private function queriesToRead(array $records): int
    {
        return count($this->questionsOf(fn (): array => $this->read($records, $this->owner)));
    }
}

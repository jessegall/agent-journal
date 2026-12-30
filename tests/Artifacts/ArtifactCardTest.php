<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use Domain\Artifacts\Http\ArtifactCard;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Http\Resolvers\DockItemCardReader;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Messages\LinkedRecordWriter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notifications\Models\Notification;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TagUseReader;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactCard::class)]
final class ArtifactCardTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use PublishesArtifacts;
    use SeedsAccounts;
    use SeedsDockItems;
    use SeedsInbox;

    private const string TITLE = 'Secret checkout screens';

    public function test_a_second_person_in_the_chat_gets_it_without_being_shared(): void
    {
        Storage::fake('artifacts');

        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $inbox = $this->openInbox('Shop', [$first, $second, $agent]);

        $this->workInRun($agent, $inbox->id);

        $artifact = $this->artifactOf($agent, self::TITLE);
        $record = RecordReference::to(Artifact::class, $artifact->id);

        $this->publishScreen($agent, $artifact->id, 0);

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record->toText()], ['checkout'])));

        $this->assertSame([true, true, 1], $this->seenBy($first, $inbox->id));
        $this->assertSame([true, true, 1], $this->seenBy($second, $inbox->id));

        $this->assertArrayHasKey($first->actorId(), $this->linesSent($agent, $inbox->id, $record));
        $this->assertStringContainsString(self::TITLE, $this->linesSent($agent, $inbox->id, $record)[$first->actorId()]);
        $this->assertArrayHasKey($second->actorId(), $this->linesSent($agent, $inbox->id, $record));

        $this->dispatch(new CreateLinkCommand("inbox:{$inbox->id}", $record->toText()));

        $line = $this->app->make(LinkedRecordWriter::class)->referencesOf($inbox->id)->getOrElse('');

        $this->assertStringNotContainsString($artifact->id, $line);
        $this->assertSame(0, Notification::query()->count());
    }

    public function test_it_is_docked_with_its_first_version_and_not_again_with_the_next(): void
    {
        Storage::fake('artifacts');

        $agent = $this->agentActor();
        $inboxId = $this->openInbox('Shop', [$this->actor(), $agent])->id;

        $this->workInRun($agent, $inboxId);

        $artifactId = $this->artifactOf($agent, self::TITLE)->id;

        $this->assertSame(0, DockItem::query()->openIn($inboxId)->count());

        $this->publishScreen($agent, $artifactId, 0);

        $this->assertSame(1, DockItem::query()->openIn($inboxId)->count());

        $this->publishScreen($agent, $artifactId, 1);

        $this->assertSame(1, DockItem::query()->openIn($inboxId)->count());
    }

    public function test_twenty_cards_are_read_with_the_queries_of_one(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $records = [];

        foreach (range(1, 20) as $number) {
            $records[] = RecordReference::to(Artifact::class, $this->artifactOf($agent, "Screens {$number}")->id);
        }

        $cards = $this->app->make(RecordCardRegistry::class);
        $one = $this->queriesOn('artifacts', fn () => $cards->cardsOf([$records[0]]));
        $all = $this->queriesOn('artifacts', fn () => $cards->cardsOf($records));

        $this->assertCount(20, $cards->cardsOf($records));
        $this->assertSame(count($one), count($all));
    }

    public function test_a_card_folds_open_to_previews_once_the_artifact_has_a_version(): void
    {
        Storage::fake('artifacts');

        $this->actor();

        $agent = $this->agentActor();
        $empty = $this->artifactOf($agent, 'Empty')->id;
        $published = $this->artifactOf($agent, 'Screens')->id;

        $this->publishScreen($agent, $published, 0);

        $cards = $this->app->make(RecordCardRegistry::class)->cardsOf([
            RecordReference::to(Artifact::class, $empty),
            RecordReference::to(Artifact::class, $published),
        ]);

        $byTitle = array_column(array_map(static fn ($card): array => $card->toArray(), $cards), null, 'title');

        $this->assertArrayNotHasKey('body', $byTitle['Empty']);
        $this->assertSame('exports/ArtifactCardBody', $byTitle['Screens']['body']['path']);
        $this->assertSame($published, $byTitle['Screens']['artifactId']);
    }

    /**
     * Publishes a next version of one screen.
     */
    private function publishScreen(Actor $agent, string $artifactId, int $basedOn): void
    {
        $this->publish($agent, $artifactId, $basedOn, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => "<h1>Orders {$basedOn}</h1>",
            ],
        ]);
    }

    /**
     * Whether the viewer sees the docked card and finds it by its title, and how many records its tag has for them.
     *
     * @param  Actor  $viewer
     * @param  string  $inboxId
     * @return array{bool, bool, int}
     */
    private function seenBy(Actor $viewer, string $inboxId): array
    {
        return $this->asActor($viewer, function () use ($viewer, $inboxId): array {
            $this->forgetSharedServices();

            $items = DockItem::query()->openIn($inboxId)->get()->all();

            $dock = json_encode(array_map(
                static fn ($item): array => $item->toArray(),
                $this->app->make(DockItemCardReader::class)->itemsOf($items),
            ), JSON_THROW_ON_ERROR);

            $query = new SearchQuery('checkout screens', 10, viewer: new Some($viewer));
            $hits = $this->app->make(Search::class)->find($query);
            $tagId = Tag::query()->named('checkout')->sole()->id;

            return [
                str_contains($dock, self::TITLE),
                $hits !== [],
                $this->app->make(TagUseReader::class)->totalOf($tagId, $viewer),
            ];
        });
    }

    /**
     * What the open page of each viewer is sent for a line about the record, by the id of the viewer.
     *
     * @param  Actor  $agent
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @return array<string, string>
     */
    private function linesSent(Actor $agent, string $inboxId, RecordReference $record): array
    {
        $this->asActor($agent, fn () => $this->app->make(ChatApi::class)->markRecord($inboxId, $record));

        $markId = ChatMark::query()->forRecord($record)->textsOf('id')[0];

        Event::fake([ChatStepShown::class]);

        $this->asActor($agent, fn () => $this->app->call([
            new ShowChatStep($inboxId, $markId, $agent->actorId()),
            'handle',
        ]));

        $sent = [];

        foreach (Event::dispatched(ChatStepShown::class) as [$step]) {
            foreach ($step->viewerIds as $viewerId) {
                $sent[$viewerId] = json_encode($step->broadcastWith(), JSON_THROW_ON_ERROR);
            }
        }

        return $sent;
    }
}

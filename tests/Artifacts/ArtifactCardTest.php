<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use Domain\Artifacts\Http\ArtifactCard;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactCard::class)]
final class ArtifactCardTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsArtifacts;
    use SeedsDockItems;
    use SeedsInbox;

    private const string TITLE = 'Secret checkout screens';

    public function test_a_second_person_in_the_chat_gets_nothing_of_it_until_shared_and_again_once_taken_back(): void
    {
        $first = $this->actor();
        $agent = $this->agentActor();
        $second = $this->newActor();
        $inbox = $this->openInbox('Shop', [$first, $second, $agent]);
        $this->workInRun($agent, $inbox->id);

        $artifact = $this->artifactOf($agent, self::TITLE);
        $record = RecordReference::to(Artifact::class, $artifact->id);

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record->toText()], ['checkout'])));

        $this->assertSame([true, true, 1], $this->seenBy($first, $inbox->id));
        $this->assertSame([false, false, 0], $this->seenBy($second, $inbox->id));

        $this->assertArrayHasKey($first->actorId(), $this->linesSent($agent, $inbox->id, $record));
        $this->assertStringContainsString(self::TITLE, $this->linesSent($agent, $inbox->id, $record)[$first->actorId()]);
        $this->assertArrayNotHasKey($second->actorId(), $this->linesSent($agent, $inbox->id, $record));

        $this->dispatch(new CreateLinkCommand("inbox:{$inbox->id}", $record->toText()));

        $line = $this->app->make(LinkedRecordWriter::class)->referencesOf($inbox->id)->getOrElse('');

        $this->assertStringNotContainsString($artifact->id, $line);
        $this->assertSame(0, Notification::query()->count());

        $audience = Audience::ofActor($second->actorId());

        $this->asActor($agent, fn () => $this->dispatch(new ShareRecordCommand($record->toText(), $audience)));

        $this->assertSame([true, true, 1], $this->seenBy($second, $inbox->id));

        $this->asActor($agent, fn () => $this->dispatch(new EndRecordShareCommand($record->toText(), $audience)));

        $this->assertSame([false, false, 0], $this->seenBy($second, $inbox->id));
        $this->assertArrayNotHasKey($second->actorId(), $this->linesSent($agent, $inbox->id, $record));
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

    /**
     * Whether the viewer sees the docked card and finds it by its title, and how many records its tag has for them.
     *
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

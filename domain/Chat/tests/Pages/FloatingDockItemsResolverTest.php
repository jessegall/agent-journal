<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Resolvers\FloatingDockItemsResolver;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Tests\Support\OpensChatWindows;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FloatingDockItemsResolver::class)]
final class FloatingDockItemsResolverTest extends EngineTestCase
{
    use OpensChatWindows;
    use SeedsDockItems;
    use SeedsInbox;

    public function test_any_page_reads_the_open_floating_cards_it_names(): void
    {
        $inboxId = $this->dockChat();
        $shown = $this->dockBookmark($inboxId);
        $closed = $this->dockBookmark($inboxId);

        $this->dispatch(new UndockItemCommand($inboxId, $closed->id, UndockItemData::new(1)));

        $strangerItemId = $this->strangerDockItem();
        $names = array_map(
            static fn (string $itemId): string => "floatingDockItems.{$itemId}",
            [$shown->id, $closed->id, $strangerItemId],
        );

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page->missing('floatingDockItems'));

        $response = $this->tabValues(implode(',', $names));
        $items = $response['props']['floatingDockItems'];

        $this->assertSame($shown->id, $items[$shown->id]['key']);
        $this->assertNull($items[$closed->id]);
        $this->assertSame($strangerItemId, $items[$strangerItemId]['key']);
    }

    public function test_a_card_that_floats_is_read_again_for_its_dock_and_its_own_record_alone(): void
    {
        $inboxId = $this->dockChat();
        $item = $this->dockBookmark($inboxId);
        $name = "floatingDockItems.{$item->id}";

        $live = $this->tabValues($name)['liveProps'];
        $dock = DataResolver::broadcastNameAt(DockItemEvent::class, RecordReference::to(Inbox::class, $inboxId));
        $ofRecord = $this->app->make(RecordCardRegistry::class)->eventsOf([RecordReference::fromText($item->record)]);

        $this->assertSame([$name], array_keys($live));
        $this->assertNotSame([], $ofRecord);
        $this->assertEqualsCanonicalizing([$dock, ...$ofRecord], $this->namesIn($live[$name]));
    }

    /**
     * The names of the events a live value listens for.
     *
     * @param  array<array-key, mixed>  $live
     * @return list<string>
     */
    private function namesIn(array $live): array
    {
        $names = [];

        array_walk_recursive($live, static function (mixed $value) use (&$names): void {
            if (is_string($value) && str_starts_with($value, '.')) {
                $names[] = $value;
            }
        });

        return $names;
    }

    /**
     * An open docked card in another chat, by its id.
     */
    private function strangerDockItem(): string
    {
        $stranger = $this->newActor();
        $strangerInboxId = $this->openInbox('Elsewhere', [$stranger])->id;

        return $this->asActor($stranger, fn (): string => $this->dockBookmark($strangerInboxId)->id);
    }
}

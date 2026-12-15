<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CloseDockItem\CloseDockItemCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Http\Resolvers\FloatingDockItemsResolver;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

#[Tests(FloatingDockItemsResolver::class)]
final class FloatingDockItemsResolverTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_any_page_reads_the_open_floating_cards_of_the_viewers_chats_only_on_request(): void
    {
        $inboxId = $this->dockChat();
        $shown = $this->dockTask($inboxId);
        $closed = $this->dockTask($inboxId);

        $this->dispatch(new CloseDockItemCommand($inboxId, $closed->id, DockItemCloser::User, DockItemVersionData::from(['version' => 1])));

        $foreignId = $this->foreignDockItem();
        $named = implode(',', [$shown->id, $closed->id, $foreignId]);

        $request = Request::create('/tasks', 'GET', server: ['HTTP_X_FLOATING_DOCK_ITEMS' => $named]);
        $items = $this->app->make(FloatingDockItemsResolver::class, ['request' => $request])->resolve();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page->missing('floatingDockItems'));

        $this->assertSame([$shown->id], array_column($items, 'key'));
    }

    /**
     * An open docked card in a chat the viewer is not in, by its id.
     */
    private function foreignDockItem(): string
    {
        $item = DockItem::query()->firstOrFail();
        $foreignId = (string) Str::ulid();
        $foreignInbox = (string) Str::ulid();

        DB::table('inboxes')->insert([
            'id' => $foreignInbox,
            'label' => 'Elsewhere',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chat_dock_items')->insert([
            'id' => $foreignId,
            'inbox_id' => $foreignInbox,
            'record' => $item->record,
            'is_pinned' => false,
            'is_waiting' => false,
            'shown_at' => now(),
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $foreignId;
    }
}

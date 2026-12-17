<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Http\Resolvers\FloatingDockItemsResolver;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia;

#[Tests(FloatingDockItemsResolver::class)]
final class FloatingDockItemsResolverTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_any_page_reads_the_open_floating_cards_it_names_on_request(): void
    {
        $inboxId = $this->dockChat();
        $shown = $this->dockTask($inboxId);
        $closed = $this->dockTask($inboxId);

        $this->dispatch(new UndockItemCommand($inboxId, $closed->id, UndockItemData::from([
            'version' => 1,
            'closer' => DockItemCloser::User,
        ])));

        $otherId = $this->otherChatDockItem();
        $named = implode(',', [$shown->id, $closed->id, $otherId]);

        $request = Request::create('/tasks', 'GET', server: ['HTTP_X_FLOATING_DOCK_ITEMS' => $named]);
        $items = $this->app->make(FloatingDockItemsResolver::class, ['request' => $request])->resolve();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page->missing('floatingDockItems'));

        $this->assertSame([$shown->id, $otherId], array_column($items, 'key'));
    }

    /**
     * An open docked card in another chat, by its id.
     */
    private function otherChatDockItem(): string
    {
        $stranger = $this->newActor();
        $data = CreateInboxData::from(['label' => 'Elsewhere']);
        $otherInboxId = $this->domain(InboxesApi::class)->create($data, [$stranger])->id;

        return $this->asActor($stranger, fn (): string => $this->dockTask($otherInboxId)->id);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Http\RecordCards;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\RecordCards\RecordCardRegistry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Override;
use Tests\Fixtures\DockCards\BookmarksDomain;
use Tests\Fixtures\DockCards\CreateBookmarkCommand;
use Tests\Fixtures\DockCards\CreateBookmarkData;

#[Tests(RecordCardRegistry::class)]
final class RecordCardRegistryTest extends EngineTestCase
{
    public function test_a_domain_beside_chat_docks_its_card_in_the_chat_its_agent_works_in(): void
    {
        $this->migrateBookmarks();

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);

        $this->workInRun($actor, InboxSubject::of($chat->id));
        $this->dispatch(new CreateBookmarkCommand(CreateBookmarkData::from(['title' => 'Later'])));

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());
    }

    public function test_without_chat_the_domain_boots_and_makes_its_record(): void
    {
        $withoutChat = array_values(array_diff(config('journal.domains'), [ChatDomain::class]));

        config(['journal.domains' => $withoutChat]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->migrateBookmarks();
        $this->actor();
        $this->dispatch(new CreateBookmarkCommand(CreateBookmarkData::from(['title' => 'Later'])));

        $this->assertDatabaseHas('fixture_bookmarks', ['title' => 'Later']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [
            BookmarksDomain::class,
        ];
    }

    /**
     * Makes the table of the bookmarks fixture domain.
     */
    private function migrateBookmarks(): void
    {
        $this->artisan('migrate', ['--path' => base_path('tests/Fixtures/DockCards/migrations'), '--realpath' => true]);
    }
}

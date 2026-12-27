<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[TestSubject(RecordCardRegistry::class)]
final class RecordCardRegistryTest extends EngineTestCase
{
    use SeedsBookmarks;
    use SeedsInbox;

    public function test_a_domain_beside_chat_docks_its_card_in_the_chat_its_agent_works_in(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->workInRun($actor, $chat->id);
        $this->bookmark('Later');

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());
    }

    public function test_without_chat_the_domain_boots_and_makes_its_record(): void
    {
        $withoutChat = array_values(array_diff(config('journal.domains'), [ChatDomain::class]));

        config(['journal.domains' => $withoutChat]);

        $this->restartDomains();

        $this->actor();
        $bookmark = $this->bookmark('Later');

        $this->assertGreaterThan(0, $bookmark->number);
        $this->assertDatabaseHas('fixture_bookmarks', ['id' => $bookmark->id, 'title' => 'Later']);
    }
}

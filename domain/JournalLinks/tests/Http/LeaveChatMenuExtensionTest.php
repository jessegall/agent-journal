<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Http\Menus\LeaveChatMenuExtension;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LeaveChatMenuExtension::class)]
final class LeaveChatMenuExtensionTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_shared_chat_is_left_from_its_menu_until_it_ended(): void
    {
        $link = $this->hostLink($this->actor());

        $leave = $this->groupsOf($link)['leave'][0];

        $this->assertSame('Leave', $leave['label']);

        $expected = ReaderActionAddress::of(LeaveJournalLinkCommand::class, $link->id, [
            'notice' => __('journal-links.link.left'),
        ]);

        $this->assertStringContainsString(
            $expected,
            json_encode($leave, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        $this->seedAsCommand(static fn () => $link->leave());

        $this->assertArrayNotHasKey('leave', $this->groupsOf($link));
    }

    public function test_who_only_reads_along_cannot_leave_it(): void
    {
        $link = $this->hostLink($this->newActor());

        $this->actor();

        $this->assertArrayNotHasKey('leave', $this->groupsOf($link));
    }

    /**
     * The items in the menu of the chat of the link by their group, as the current actor opens it.
     *
     * @param  JournalLink  $link
     * @return array<string, list<array<string, mixed>>>
     */
    private function groupsOf(JournalLink $link): array
    {
        $actor = $this->app->make(CurrentActor::class)->actor();
        $request = new MenuRequest(ChatMenu::KEY, $link->inbox_id->get(), $actor);

        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)
            ->map(static fn (MenuData $menu): array => $menu->toArray()['groups'])
            ->getOrElse([]);

        return array_column($groups, 'items', 'key');
    }
}

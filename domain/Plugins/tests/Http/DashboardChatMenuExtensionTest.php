<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Plugins\Http\Menus\DashboardChatMenuExtension;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DashboardChatMenuExtension::class)]
final class DashboardChatMenuExtensionTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_the_menu_of_a_chat_has_a_line_for_each_dashboard_of_the_project_its_agent_works_in(): void
    {
        $choice = $this->choiceWithDashboard();
        $inbox = $this->chatInProjectOf($choice);

        $dashboards = $this->groupsOf($inbox->id)['dashboards'];

        $this->assertCount(1, $dashboards);

        $this->assertStringContainsString(
            route('chats.plugins.show', [$inbox->id, $choice->pluginId], absolute: false),
            json_encode($dashboards, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    public function test_the_menu_of_another_chat_has_none(): void
    {
        $this->chatInProjectOf($this->choiceWithDashboard());

        $inbox = $this->inboxWith($this->owner, $this->newActor());

        $this->assertEmpty($this->groupsOf($inbox->id)['dashboards'] ?? []);
    }

    /**
     * The items in the menu of the chat by their group, as the owner opens it.
     *
     * @param  string  $inboxId
     * @return array<string, list<array<string, mixed>>>
     */
    private function groupsOf(string $inboxId): array
    {
        $request = new MenuRequest(ChatMenu::KEY, $inboxId, $this->owner);

        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)
            ->map(static fn (MenuData $menu): array => $menu->toArray()['groups'])
            ->getOrElse([]);

        return array_column($groups, 'items', 'key');
    }
}

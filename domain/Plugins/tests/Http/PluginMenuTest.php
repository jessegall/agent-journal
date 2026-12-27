<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuReplyData;
use Domain\Plugins\Http\Menus\PluginMenu;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(PluginMenu::class)]
final class PluginMenuTest extends PluginPageTestCase
{
    use StagesPluginReleases;

    public function test_only_an_owner_opens_the_menu_of_a_plugin(): void
    {
        $page = route('plugins.show', $this->stagedImport('1.0.0')->pluginId);
        $mark = $this->get($page)->inertiaProps('plugin.contextMenu.mark');

        $this->assertTrue($this->replyFor($this->owner, $mark)->menu->isDefined());
        $this->assertTrue($this->replyFor($this->newActor(), $mark)->menu->isEmpty());
    }

    /**
     * What the menu of the mark answers the actor.
     */
    private function replyFor(Actor $actor, string $mark): MenuReplyData
    {
        return $this->app->make(ContextMenuRegistry::class)->replyTo('test-menu', $mark, $actor);
    }
}

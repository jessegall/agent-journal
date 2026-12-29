<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\ExtensionMenu;
use App\Http\Menus\MenuRequest;
use Domain\Memory\MemoryDomain;
use Tests\Engine\Extensions\SeedsExtensionData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionMenu::class)]
final class ExtensionMenuTest extends EngineTestCase
{
    use SeedsExtensionData;

    public function test_an_owner_opens_turns_off_visits_and_uninstalls_in_that_order(): void
    {
        $owner = $this->actingOwner();
        $facts = ExtensionFacts::from(['tables' => ['boxlabels_teams']]);
        $extension = $this->extensionWithData('box-labels', $facts, ['boxlabels_teams' => 2]);
        $version = $this->keptVersion('box-labels', $facts);

        $this->installsList(['box-labels' => $version], domains: ['box-labels' => MemoryDomain::class]);

        $menu = $this->open($extension->id, $owner)->get()->toArray();
        [$first, $last] = $menu['groups'];

        $this->assertSame(['Open', 'Turn off', 'Open its repository'], array_column($first['items'], 'label'));
        $this->assertSame('open-address', $first['items'][2]['action']['type']);
        $this->assertSame(['Uninstall…'], array_column($last['items'], 'label'));
        $this->assertTrue($last['items'][0]['dangerous']);
        $this->assertCount(1, $menu['forms']);
    }

    public function test_one_that_is_not_an_owner_has_no_menu(): void
    {
        $this->keptVersion('box-labels');

        $actor = $this->actor();

        $this->assertTrue($this->open(Extension::query()->sole()->id, $actor)->isEmpty());
    }

    /**
     * @param  string  $extensionId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $extensionId, Actor $actor): Option
    {
        $request = MenuRequest::of(ExtensionMenu::KEY, $extensionId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}

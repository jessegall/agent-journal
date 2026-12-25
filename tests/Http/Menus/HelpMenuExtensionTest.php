<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Http\Menus\HelpMenuExtension;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(HelpMenuExtension::class)]
final class HelpMenuExtensionTest extends EngineTestCase
{
    public function test_the_menu_of_a_page_ends_with_the_help_about_its_subject(): void
    {
        $this->actor();

        $this->assertHelpIn('/tasks', '/help/subjects/tasks/how-tasks-work');
    }

    public function test_a_page_of_the_journal_itself_opens_the_help_of_its_own_part(): void
    {
        $this->actor();

        $this->assertHelpIn('/settings', '/help/subjects/settings/settings');
    }

    /**
     * Checks that the last item of the menu of the page opens the help at the address.
     */
    private function assertHelpIn(string $page, string $help): void
    {
        $mark = 'page/'.rawurlencode($page);

        $isLast = static function (Collection $groups) use ($help): bool {
            $item = array_last($groups->last()['items']);

            return $item['label'] === __('core.http.menus.page_menu.help')
                && str_contains((string) json_encode($item, JSON_UNESCAPED_SLASHES), $help);
        };

        $this->get("{$page}?menuTarget={$mark}&menuOpening=first")->assertInertia(
            fn (AssertableInertia $shown) => $shown->reloadOnly(
                'menuReply',
                fn (AssertableInertia $reload) => $reload->where('menuReply.menu.groups', $isLast),
            ),
        );
    }
}

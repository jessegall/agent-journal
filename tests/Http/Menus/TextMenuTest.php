<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Enums\TextEdit;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\TextMenu;

#[EngineTest(TextMenu::class)]
final class TextMenuTest extends EngineTestCase
{
    public function test_a_text_field_offers_cut_copy_paste_and_select_all(): void
    {
        $this->assertSame(['cut', 'copy', 'paste', 'select-all'], $this->editsOf(TextMenu::FIELD));
    }

    public function test_selected_text_outside_a_field_offers_copy(): void
    {
        $this->assertSame([TextEdit::Copy->value], $this->editsOf(TextMenu::SELECTION));
    }

    public function test_an_unknown_subject_has_no_menu(): void
    {
        $request = MenuRequest::of(TextMenu::KEY, 'paragraph', $this->actor());

        $this->assertTrue($this->app->make(ContextMenuRegistry::class)->open($request)->isEmpty());
    }

    /**
     * The edits of the text menu of the subject, in order.
     *
     * @param  string  $subject
     * @return list<string>
     */
    private function editsOf(string $subject): array
    {
        $request = MenuRequest::of(TextMenu::KEY, $subject, $this->actor());
        $items = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'][0]['items'];

        return array_map(static fn (array $item): string => $item['action']['edit'], $items);
    }
}

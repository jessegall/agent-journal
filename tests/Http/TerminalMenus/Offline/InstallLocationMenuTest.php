<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\ClearField;
use App\Http\TerminalMenus\Actions\DeleteCharacter;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Actions\Previous;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Enums\MenuTextLook;
use App\Http\TerminalMenus\Offline\InstallLocationMenu;

#[TerminalMenuTest(InstallLocationMenu::class)]
final class InstallLocationMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallLocationMenu::class)->toMenuResponse();

        $this->assertSame('install-location', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_location_menu.title'), $response->title);
    }

    public function test_it_reads_the_folder_the_address_and_the_name_and_moves_on_or_back(): void
    {
        $sections = app(InstallLocationMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'text', 'field', 'field', 'field', 'keys'], $this->typesOf($sections));
        $this->assertSame('{state.name}', $sections[4]->field->value->get());
        $this->assertEquals([new Next()->hint(), new GoOn()->hint(), new GoBack()->hint()], $sections[5]->keys);
    }

    public function test_a_boxed_note_under_the_header_shows_where_to_point_the_domain(): void
    {
        $note = app(InstallLocationMenu::class)->toMenuResponse()->sections[1];

        $this->assertSame(MenuTextLook::Boxed, $note->look);
        $this->assertSame(['{state.reach_note}'], $note->lines);
    }

    public function test_each_key_does_what_its_first_binding_says(): void
    {
        $bindings = app(InstallLocationMenu::class)->toMenuResponse()->bindings;

        $this->assertSame([
            'up' => new Previous()->name(),
            'down' => new Next()->name(),
            'tab' => new Next()->name(),
            'enter' => new Choose()->name(),
            'backspace' => new DeleteCharacter()->name(),
            'ctrl+u' => new ClearField()->name(),
            'ctrl+d' => new Quit()->name(),
            'f12' => new Quit()->name(),
            'escape' => new GoBack()->name(),
        ], [
            'up' => $this->actionOf($bindings, 'up'),
            'down' => $this->actionOf($bindings, 'down'),
            'tab' => $this->actionOf($bindings, 'tab'),
            'enter' => $this->actionOf($bindings, 'enter'),
            'backspace' => $this->actionOf($bindings, 'backspace'),
            'ctrl+u' => $this->actionOf($bindings, 'ctrl+u'),
            'ctrl+d' => $this->actionOf($bindings, 'ctrl+d'),
            'f12' => $this->actionOf($bindings, 'f12'),
            'escape' => $this->actionOf($bindings, 'escape'),
        ]);
    }

    public function test_esc_quits_after_the_key_line_for_a_screen_that_does_not_bind_it(): void
    {
        $bindings = app(InstallLocationMenu::class)->toMenuResponse()->bindings;

        $this->assertEquals(new Quit()->hint(), $bindings[array_key_last($bindings)]);
    }

    /**
     * The type of the action of the first binding that reads the input.
     *
     * @param  list<MenuKeyData>  $bindings
     * @param  string  $input
     * @return string
     */
    private function actionOf(array $bindings, string $input): string
    {
        foreach ($bindings as $binding) {
            if (in_array($input, $binding->input, true)) {
                return $binding->onSelect['type'];
            }
        }

        return '';
    }

    /**
     * The type of each section.
     *
     * @param  list<object>  $sections
     * @return list<string>
     */
    private function typesOf(array $sections): array
    {
        return array_map($this->typeOf(...), $sections);
    }

    /**
     * The type of one section.
     */
    private function typeOf(object $section): string
    {
        return $section->type;
    }
}

<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Offline\InstallDetailsMenu;

#[TerminalMenuTest(InstallDetailsMenu::class)]
final class InstallDetailsMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallDetailsMenu::class)->toMenuResponse();

        $this->assertSame('install-details', $response->key);
        $this->assertSame('{state.failed_title}', $response->title);
    }

    public function test_it_shows_the_details_and_goes_back(): void
    {
        $sections = app(InstallDetailsMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'text', 'keys'], $this->typesOf($sections));
        $this->assertSame(['{state.details}'], $sections[1]->lines);
        $this->assertEquals([new GoBack()->hint(), new GoBack()->hint()], $sections[2]->keys);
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

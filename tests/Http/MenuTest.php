<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\CreationFieldData;
use App\Http\Enums\CreationFieldType;
use App\Http\TerminalMenus\Exceptions\MenuSectionRefused;
use App\Http\TerminalMenus\Menu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Menu::class)]
final class MenuTest extends EngineTestCase
{
    public function test_a_field_keeps_the_error_of_its_last_value(): void
    {
        $section = Menu::fieldWithError(CreationFieldData::text('folder', 'Folder', ''), 'missing')->toArray();

        $this->assertSame(['field', 'missing'], [$section['type'], $section['error']]);
    }

    public function test_a_field_of_several_lines_is_refused(): void
    {
        $field = CreationFieldData::multiline('notes', 'Notes', '');

        $this->expectExceptionObject(MenuSectionRefused::fieldType('notes', CreationFieldType::Multiline));

        Menu::field($field);
    }
}

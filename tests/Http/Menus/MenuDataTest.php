<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MenuData::class)]
final class MenuDataTest extends EngineTestCase
{
    private const string REFERENCE = 'document:42';

    public function test_a_built_menu_sends_its_key_and_the_type_and_fields_of_each_action(): void
    {
        $copy = MenuItemData::action('copy', 'Copy reference', CopyTextMenuActionData::from([
            'text' => self::REFERENCE,
        ]));

        $menu = MenuData::forSubject('record/document:42', self::REFERENCE, [MenuGroupData::items('copy', [$copy])])->toArray();

        $this->assertSame('record/document:42', $menu['key']);
        $this->assertSame('copy-text', $menu['groups'][0]['items'][0]['action']['type']);
        $this->assertSame(self::REFERENCE, $menu['groups'][0]['items'][0]['action']['text']);
    }

    public function test_a_new_group_lands_before_the_delete(): void
    {
        $delete = PageActionData::deleteThrough(DeleteLinkCommand::class, '01jd8x0g9m3qz6v4k2t7r5w1ca', 'Delete?', 'Deleted.');

        $menu = MenuData::forSubject('record/project:1', 'project:1', [
            MenuGroupData::ofDelete(Option::fromValue($delete)),
        ])
            ->withGroup(MenuGroupData::items('open', []));

        $this->assertSame(['open', MenuGroupData::DELETE], array_column($menu->toArray()['groups'], 'key'));
    }

    public function test_a_delete_is_dangerous_and_the_record_keeps_it_apart(): void
    {
        $linkId = '01jd8x0g9m3qz6v4k2t7r5w1ca';
        $actions = RecordActionsData::of([])->withDelete(DeleteLinkCommand::class, $linkId, 'Delete?', 'Deleted.');

        $this->assertSame([], $actions->actions);
        $this->assertTrue($actions->delete->get()->isDangerous);
        $this->assertSame([$linkId], $actions->delete->get()->removes);
    }
}

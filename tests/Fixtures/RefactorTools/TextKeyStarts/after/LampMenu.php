<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TextKeyStarts;

/**
 * The menu of a lamp, which names the start of its keys once.
 */
final class LampMenu
{
    /**
     * The start of the keys of its texts.
     */
    private const string PREFIX = 'rooms.lamps';

    /**
     * The menu's title, its first item and its second.
     *
     * @return list<string>
     */
    public function texts(): array
    {
        return [__('lamps.page.title'), __(self::PREFIX.'.on'), __('rooms.lamps.off')];
    }

    /**
     * The text of the item, by the state it switches to.
     */
    public function item(string $state): string
    {
        return __("rooms.lamps.{$state}").__('rooms.lamps.'.$state);
    }
}

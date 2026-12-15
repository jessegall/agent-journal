<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuKeyActionValidator;

final class HandMadeKeysMenu
{
    /** @return list<object> */
    public function keys(): array
    {
        return [
            MenuKeyData::from(['key' => __('menus.escape'), 'label' => __('menus.back')]),
        ];
    }
}

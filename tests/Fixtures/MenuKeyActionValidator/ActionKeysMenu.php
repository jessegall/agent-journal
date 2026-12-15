<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuKeyActionValidator;

final class ActionKeysMenu
{
    /** @return list<object> */
    public function keys(): array
    {
        return [
            new Choose(),
            new GoBack(),
        ];
    }
}

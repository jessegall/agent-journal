<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

/**
 * A domain that adds child screens to the screens of itself or of another domain.
 */
interface ChildScreenProvider
{
    /**
     * The domain's child screens.
     *
     * @return list<class-string<ChildScreen>>
     */
    public function childScreens(): array;
}

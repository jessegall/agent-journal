<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Enums\Icon;
use App\Http\Pages\Setups\Contracts\SetupOption;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Override;

/**
 * A way to connect a project whose card goes to the first step of the way: in the setup, and in the add project dialog.
 * Each way gives its choice, icon, the routes of its first steps, its title and its line.
 */
abstract readonly class RoutedSetupOption implements SetupOption
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function option(): SetupOptionData
    {
        return $this->cardTo($this->setupRoute());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function dialogOption(): SetupOptionData
    {
        return $this->cardTo($this->dialogRoute());
    }

    /**
     * The choice the way's card stands for.
     */
    abstract protected function choice(): string;

    /**
     * The icon of the way's card.
     */
    abstract protected function icon(): Icon;

    /**
     * The name of the route of the way's first step in the setup.
     */
    abstract protected function setupRoute(): string;

    /**
     * The name of the route of the way's first step in the add project dialog.
     */
    abstract protected function dialogRoute(): string;

    /**
     * The title of the way's card.
     */
    abstract protected function title(): string;

    /**
     * The line under the title of the way's card.
     */
    abstract protected function line(): string;

    /**
     * The card of the way, going to the address of the named route.
     */
    private function cardTo(string $routeName): SetupOptionData
    {
        $href = route($routeName);

        return SetupOptionData::linkTo($href, $this->choice(), $this->icon(), $this->title(), $this->line());
    }
}

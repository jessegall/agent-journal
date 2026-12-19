<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\Setups\Data\SetupOptionData;

/**
 * One way to connect a project: its card in the setup, in the add project dialog and in a list of projects to start in,
 * each going to the first step of the way.
 */
abstract readonly class SetupOption
{
    public function __construct(private Icon $icon) {}

    /**
     * Whether the way can be offered now, such as when the service it connects to is available.
     */
    public function isOffered(): bool
    {
        return true;
    }

    /**
     * The card in the setup.
     */
    final public function option(): SetupOptionData
    {
        return $this->cardTo($this->setupRoute());
    }

    /**
     * The card in the add project dialog.
     */
    final public function dialogOption(): SetupOptionData
    {
        return $this->cardTo($this->dialogRoute());
    }

    /**
     * The item a list of projects to start in ends with to connect a project this way; none when the list offers the way
     * already.
     *
     * @return Option<CreationOptionData>
     */
    final public function projectListOption(): Option
    {
        return $this->projectListLabel()->map($this->listOptionNamed(...));
    }

    /**
     * What the way is called in a list of projects to start in; none when the list offers the way already.
     *
     * @return Option<string>
     */
    protected function projectListLabel(): Option
    {
        return new None();
    }

    /**
     * The choice the way's card stands for.
     */
    abstract protected function choice(): string;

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

        return SetupOptionData::linkTo($href, $this->choice(), $this->icon, $this->title(), $this->line());
    }

    /**
     * The item of the way in a list of projects, under the label.
     */
    private function listOptionNamed(string $label): CreationOptionData
    {
        $href = route($this->dialogRoute());

        return CreationOptionData::linkTo("connect-{$this->choice()}", $label, $this->line(), $href, $this->icon);
    }
}

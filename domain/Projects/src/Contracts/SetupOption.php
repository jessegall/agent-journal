<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Pages\Setups\Data\SetupOptionData;

/**
 * One way to connect a project: its card in the setup, in the add project dialog and in a list of projects to start in,
 * each going to the first step of the way.
 */
abstract readonly class SetupOption
{
    public function __construct(private Icon $icon) {}

    /**
     * The card in the setup, going to the way's first step; none for a way the setup does not offer.
     *
     * @return Option<SetupOptionData>
     */
    public function option(): Option
    {
        return $this->setupRoute()->map($this->optionAt(...));
    }

    /**
     * The card in the add project dialog.
     */
    final public function dialogOption(): SetupOptionData
    {
        return SetupOptionData::opening($this->dialog(), $this->choice(), $this->icon, $this->title(), $this->line());
    }

    /**
     * The card of the way where the code is asked: one that a name alone makes a project with is acted on in place, and
     * every other opens its first step.
     */
    final public function codeOption(): SetupOptionData
    {
        return $this->createHref()->flatMap(fn (): Option => $this->option())->getOrElse($this->dialogOption());
    }

    /**
     * Whether the code of a project connected this way is worked on in Docker.
     */
    public function isInDocker(): bool
    {
        return true;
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
     * Where a name alone makes a project this way; none when the way needs more.
     *
     * @return Option<string>
     */
    public function createHref(): Option
    {
        return new None();
    }

    /**
     * The menu of what can be added this way at once, such as repositories to clone; none when the way needs more.
     *
     * @return Option<MenuReferenceData>
     */
    public function menu(): Option
    {
        return new None();
    }

    /**
     * Whether a project can be connected this way from where the user has the journal open.
     */
    public function isOffered(): bool
    {
        return true;
    }

    /**
     * The choice the way's card stands for.
     */
    abstract protected function choice(): string;

    /**
     * The name of the route of the way's first step in the setup; none for a way the setup does not offer.
     *
     * @return Option<string>
     */
    abstract protected function setupRoute(): Option;

    /**
     * The first step of this way in the add project dialog.
     */
    abstract protected function dialog(): DialogReferenceData;

    /**
     * The title of the way's card.
     */
    abstract protected function title(): string;

    /**
     * The line under the title of the way's card.
     */
    abstract protected function line(): string;

    /**
     * The card in the setup that goes to the route.
     */
    private function optionAt(string $route): SetupOptionData
    {
        return SetupOptionData::linkTo(route($route), $this->choice(), $this->icon, $this->title(), $this->line());
    }

    /**
     * The item of the way in a list of projects, under the label.
     */
    private function listOptionNamed(string $label): CreationOptionData
    {
        return CreationOptionData::opening(
            "connect-{$this->choice()}",
            $label,
            $this->line(),
            $this->dialog(),
            $this->icon,
        );
    }
}

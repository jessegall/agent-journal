<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\Setups;

use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use App\Deprecated\Http\Pages\Setups\Data\SetupOptionData;
use App\Deprecated\Http\Pages\Setups\Data\SetupStepLayoutData;
use Spatie\LaravelData\Optional;

/**
 * A page drawn in the setup frame: it names its title, its line and the buttons and cards it offers, which the frame
 * lays out. A step of a setup run and a page outside any run, such as the first account's steps and sign-in, extend it.
 *
 * @deprecated
 */
abstract class SetupPageLayout extends PageObject
{
    /**
     * The page's heading.
     */
    abstract protected function title(): string;

    /**
     * The line under the page's heading.
     */
    abstract protected function line(): string;

    /**
     * The button that leads back, none on a page that cannot go back.
     */
    protected function back(): SetupActionData|Optional
    {
        return Optional::create();
    }

    /**
     * The button that leads on, none on a page the user moves on from in its own content.
     */
    protected function primary(): SetupActionData|Optional
    {
        return Optional::create();
    }

    /**
     * The cards of the ways on that the page offers, one choice each.
     *
     * @return list<SetupOptionData>
     */
    protected function options(): array
    {
        return [];
    }

    /**
     * Whether the page stands in the middle, as a greeting or a last step does.
     */
    protected function isCentred(): bool
    {
        return false;
    }

    /**
     * Whether the page takes the wide column, for a long command.
     */
    protected function isWide(): bool
    {
        return false;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }

    /**
     * How the frame draws the page.
     */
    protected function layoutOf(): SetupStepLayoutData
    {
        return SetupStepLayoutData::from([
            'title' => $this->title(),
            'line' => $this->line(),
            'back' => $this->back(),
            'primary' => $this->primary(),
            'options' => $this->options(),
            'isCentred' => $this->isCentred(),
            'isWide' => $this->isWide(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Http\Data\DialogPageData;
use App\Http\Data\PageComponentData;
use App\Http\Pages\PageObject;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page that is a dialog over the page it was opened from, which stays as it was and is there again once the dialog
 * closes; opened on its own, it shows over the journal's frame. Its body is the component it names, given the page's
 * other values.
 */
abstract class DialogPageLayout extends PageObject
{
    /**
     * The dialog's title, where Close goes and the values the page behind is opened with.
     */
    #[Computed]
    public ClosureLazy|DialogPageData $dialog {
        get => Lazy::closure($this->dialogData(...));
    }

    /**
     * The component that draws the dialog's body.
     */
    #[Computed]
    public ClosureLazy|PageComponentData $body {
        get => Lazy::closure($this->bodyComponent(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'dialog/Index';
    }

    /**
     * The dialog's title.
     */
    abstract protected function dialogTitle(): string;

    /**
     * The class whose owner holds the component of the dialog's body: the page itself, unless a layout draws it.
     *
     * @return class-string
     */
    protected function bodyOwner(): string
    {
        return static::class;
    }

    /**
     * The path of the component that draws the dialog's body, from the resources/js folder of its owner.
     */
    abstract protected function bodyPath(): string;

    /**
     * Where Close goes when the dialog was opened on its own.
     */
    abstract protected function closeHref(): string;

    /**
     * The values the page behind is opened with once the dialog closes; none unless the dialog made something to show.
     *
     * @return array<string, string>
     */
    protected function closeValues(): array
    {
        return [];
    }

    /**
     * The dialog's frame.
     */
    private function dialogData(): DialogPageData
    {
        return DialogPageData::from([
            'title' => $this->dialogTitle(),
            'closeHref' => $this->closeHref(),
            'closeValues' => $this->closeValues(),
        ]);
    }

    /**
     * The component of the dialog's body, with its owner.
     */
    private function bodyComponent(): PageComponentData
    {
        return PageComponentData::ofPage($this->bodyOwner(), $this->bodyPath());
    }
}

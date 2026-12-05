<?php

declare(strict_types=1);

namespace App\Http\Pages;

use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;

/**
 * A page's data: it names its Inertia component, which JournalController::renderPage renders it with, and a property
 * typed LiveProp is read again on the events its Resolver attribute names in `live`.
 */
abstract class PageObject extends Data
{
    /**
     * The browser tab's title, worked out only when the page is sent whole: none when the page names none beside its
     * layout.
     */
    #[Computed, TypeScriptOptional]
    public ClosureLazy|string|null $title {
        get => Lazy::closure($this->tabTitle(...));
    }

    /**
     * The Inertia component that draws the page.
     */
    abstract public function component(): string;

    /**
     * The browser tab's title, when the page names one beside its layout.
     */
    protected function tabTitle(): string|null
    {
        return null;
    }

    /**
     * A property's value, read through its live prop when it is one, as the page builds what it shows from it.
     *
     * @template TValue
     *
     * @param  LiveProp|TValue  $property
     * @return TValue
     */
    protected function valueOf(mixed $property): mixed
    {
        if ($property instanceof LiveProp) {
            return $property();
        }

        return $property;
    }
}

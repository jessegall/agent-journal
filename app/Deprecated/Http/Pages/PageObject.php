<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages;

use App\Deprecated\Http\PagePropertySet;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;

/**
 * A page's data: it names its Inertia component, which JournalController::renderPage renders it with, and a property
 * typed LiveProp is read again on the events its DataResolver attribute names in `invalidatedBy`.
 *
 * @deprecated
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
     * The props the page adds beside its declared ones, gathered in one pass: a name chosen by two producers fails.
     *
     * @return array<string, mixed>
     */
    final public function with(): array
    {
        $fields = new PagePropertySet();
        $fields->reserve(static::class, $this->declaredFieldNames());
        $fields->add(parent::class, parent::with());
        $this->contributePageProperties($fields);

        return $fields->values();
    }

    /**
     * The browser tab's title, when the page names one beside its layout.
     */
    protected function tabTitle(): string|null
    {
        return null;
    }

    /**
     * Adds the props the page makes only for this request, such as a panel's or a scroll occurrence's; a page with
     * none adds nothing.
     */
    protected function contributePageProperties(PagePropertySet $fields): void {}

    /**
     * @return list<string>
     */
    private function declaredFieldNames(): array
    {
        $sent = array_filter(Reflector::of(static::class)->properties(), self::isSent(...));

        return array_values(array_map(self::nameOf(...), $sent));
    }

    private static function isSent(ReflectedProperty $property): bool
    {
        return $property->isPublic() && ! $property->isStatic() && ! $property->isMarkedWith(Hidden::class);
    }

    private static function nameOf(ReflectedProperty $property): string
    {
        return $property->name();
    }
}

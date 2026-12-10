<?php

declare(strict_types=1);

namespace App\Deprecated\Http\ChildPages;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Inertia\DeferProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\LaravelData\Support\Lazy\InertiaDeferred;
use Spatie\LaravelData\Support\Lazy\InertiaLazy;

/**
 * The properties of a child page, read from its class: those a child visit may send, and the lazy ones a page keeps
 * in the browser once it has loaded them.
 *
 * @deprecated
 */
final readonly class ChildPagePropertyReader
{
    /**
     * The props a page reads only when a reload names them, which never join a child visit.
     */
    private const array READ_ON_REQUEST = [
        OptionalProp::class,
        DeferProp::class,
        InertiaLazy::class,
        InertiaDeferred::class,
    ];

    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * The public properties a child page and the child page layouts it extends declare, leaving out those of the page
     * it opens over, such as the list it shares, and those read only on request or hidden.
     *
     * @param  class-string<ChildPage>  $page
     * @return list<string>
     */
    public function sentBy(string $page): array
    {
        $childClasses = array_filter($this->reflectors->make($page)->lineage(), $this->isChildPage(...));
        $childProperties = array_map($this->declaredPropertiesOf(...), $childClasses);
        $declared = array_merge(...$childProperties);

        return $this->sentNames($declared);
    }

    /**
     * What a visit from another page of the same record selects: the props the child page sends, less the lazy ones
     * every page of its record already holds, such as the agent page's target.
     *
     * @param  class-string<ChildPage>  $page
     * @return list<string>
     */
    public function selectedBySibling(string $page): array
    {
        $selected = array_diff($this->sentBy($page), $this->loadedBy($page));

        return array_values($selected);
    }

    /**
     * @param  class-string<ChildPageProvider>  $page
     * @return list<string>
     */
    public function sentByParent(string $page): array
    {
        $parent = $this->reflectors->make($page);
        $properties = $parent->declaredProperties();

        return $this->sentNames($properties);
    }

    /**
     * The lazy properties the pages a child page extends have loaded once it is shown, such as the agent page's
     * target; the child page's own lazy properties are left out, since a visit to it reads them.
     *
     * @param  class-string<ChildPage>  $page
     * @return list<string>
     */
    public function loadedBy(string $page): array
    {
        $class = $this->reflectors->make($page);
        $loaded = array_filter($class->properties(), $this->isLoadedLazily(...));
        $names = array_map($this->nameOf(...), $loaded);
        $declared = $class->declaredProperties();
        $declaredByPage = array_map($this->nameOf(...), $declared);

        $addedByPanels = array_diff($names, $declaredByPage);

        return array_values($addedByPanels);
    }

    /**
     * @param  Reflector<object>  $class
     */
    private function isChildPage(Reflector $class): bool
    {
        return $class->implements(ChildPage::class);
    }

    /**
     * @param  Reflector<object>  $class
     * @return list<ReflectedProperty>
     */
    private function declaredPropertiesOf(Reflector $class): array
    {
        return $class->declaredProperties();
    }

    /**
     * @param  list<ReflectedProperty>  $properties
     * @return list<string>
     */
    private function sentNames(array $properties): array
    {
        $sent = array_filter($properties, $this->isSent(...));
        $names = array_map($this->nameOf(...), $sent);

        return array_values($names);
    }

    private function isSent(ReflectedProperty $property): bool
    {
        $readOnRequest = array_intersect($this->typeNames($property), self::READ_ON_REQUEST);

        return $this->isPageValue($property) && $readOnRequest === [];
    }

    /**
     * A lazy prop its resolver fills with the record's data, which every page of the record shares; a computed prop is
     * worked out from the page itself, such as the tab's component, so each page sends its own.
     */
    private function isLoadedLazily(ReflectedProperty $property): bool
    {
        $isLazy = in_array(ClosureLazy::class, $this->typeNames($property), true);

        return $this->isPageValue($property) && $isLazy && $property->isMarkedWith(DataResolver::class);
    }

    private function isPageValue(ReflectedProperty $property): bool
    {
        return $property->isPublic() && ! $property->isStatic() && ! $property->isMarkedWith(Hidden::class);
    }

    /**
     * @return list<string>
     */
    private function typeNames(ReflectedProperty $property): array
    {
        return $property->type()->map($this->classNamesOf(...))->getOrElse([]);
    }

    /**
     * @return list<string>
     */
    private function classNamesOf(DeclaredType $type): array
    {
        return $type->classNames();
    }

    private function nameOf(ReflectedProperty $property): string
    {
        return $property->name();
    }
}

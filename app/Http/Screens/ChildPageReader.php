<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Attributes\Scoped;
use App\Http\Dialogs\OpenDialogReader;
use App\Http\Live\LateOptionalValue;
use App\Http\Screens\Contracts\RootPageLayout;
use App\Http\Screens\Dto\PageAddress;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\Mergeable;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Reads what a page adds to the one the browser shows. Both pages have the props of the classes they share, and such a prop
 * has the same value on both while the part of the address that belongs to its class is the same.
 */
final readonly class ChildPageReader
{
    /**
     * The types of props the browser may keep: those it reads again when they change, and those that never do. A lazy or
     * plain value comes with every page, so it may say which page is open and never grows old.
     */
    private const array KEPT_TYPES = [LiveProp::class, ScrollProp::class, OnceProp::class];

    /**
     * The types of props a page never opens with: those read on request, and those read once the page shows.
     */
    private const array LATER_TYPES = [OptionalProp::class, DeferProp::class];

    public function __construct(private ReflectorFactory $reflectors, private PageFamilyReader $families) {}

    /**
     * The names of the props the browser has already, as the shown page has them with the same value; none for the page
     * shown itself, which is visited again to read it anew, and none for a page of another root, which loads whole.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return list<string>
     */
    public function keptNamesBetween(PageAddress $shown, PageAddress $destination): array
    {
        if ($shown->equals($destination) || $this->isOfAnotherRoot($shown, $destination)) {
            return [];
        }

        $names = [];

        foreach ($this->sharedClassOf($shown, $destination) as $shared) {
            foreach ($this->propsOf($shared->name()) as $property) {
                if ($this->isKept($property, $shared, $shown, $destination)) {
                    $names[] = $property->name();
                }
            }
        }

        return $names;
    }

    /**
     * The names of the props the browser drops: those only the page shown has, the dialog open over it, and what is read
     * after a page opened, as it is of the page shown. A live value that is read later stays, as the browser would let go of
     * what it listens for with it.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return list<string>
     */
    public function droppedNamesBetween(PageAddress $shown, PageAddress $destination): array
    {
        $listening = $this->typedNamesOf($destination->page, [LateOptionalValue::class]);
        $openedLater = array_diff($this->typedNamesOf($destination->page, self::LATER_TYPES), $listening);
        $opened = array_diff(self::namesOf($this->propsOf($destination->page)), $openedLater);
        $dropped = array_diff(self::namesOf($this->propsOf($shown->page)), $opened);

        return [...array_values($dropped), OpenDialogReader::VALUE_NAME];
    }

    /**
     * The names of the lists the page sends that grow as the viewer scrolls. Each starts anew, as Inertia would add it to
     * the list the page shown has under the same name.
     *
     * @param  class-string  $page
     * @param  list<string>  $kept
     * @return list<string>
     */
    public function addedListsOf(string $page, array $kept): array
    {
        $added = array_diff($this->typedNamesOf($page, [Mergeable::class]), $kept);

        return array_values($added);
    }

    /**
     * Whether the page belongs to a root the page shown does not belong to, such as another chat.
     */
    private function isOfAnotherRoot(PageAddress $shown, PageAddress $destination): bool
    {
        $roots = array_filter(
            $this->reflectors->make($destination->page)->classAndParents(),
            static fn (Reflector $class): bool => $class->is(RootPageLayout::class),
        );

        foreach (Option::fromValue(array_last($roots)) as $root) {
            return ! $this->reflectors->make($shown->page)->is($root->name())
                || ! $shown->hasSameValues($destination, $this->families->routeValuesOf($root->name()));
        }

        return false;
    }

    /**
     * Whether the browser may keep the prop: one of a kept type, which both pages have from the class they share, with the
     * same value. One whose value follows the open page is never kept.
     *
     * @param  ReflectedProperty  $property
     * @param  Reflector<object>  $shared
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return bool
     */
    private function isKept(
        ReflectedProperty $property,
        Reflector $shared,
        PageAddress $shown,
        PageAddress $destination,
    ): bool {
        return ! $property->isMarkedWith(DiffersPerPage::class)
            && $this->isTyped($property, self::KEPT_TYPES)
            && $this->isDeclaredFor($shown->page, $property)
            && $this->isDeclaredFor($destination->page, $property)
            && $this->isSameOn($shown, $destination, $property, $shared);
    }

    /**
     * The props a page sends, without the values it only works with.
     *
     * @param  class-string  $page
     * @return list<ReflectedProperty>
     */
    private function propsOf(string $page): array
    {
        $properties = $this->reflectors->make($page)->properties();
        $sent = array_filter($properties, self::isSent(...));

        return array_values($sent);
    }

    /**
     * Whether the page sends the property to the browser.
     */
    private static function isSent(ReflectedProperty $property): bool
    {
        return $property->isPublic() && ! $property->isStatic() && ! $property->isMarkedWith(Hidden::class);
    }

    /**
     * The names of the props.
     *
     * @param  list<ReflectedProperty>  $properties
     * @return list<string>
     */
    private static function namesOf(array $properties): array
    {
        return array_map(static fn (ReflectedProperty $property): string => $property->name(), $properties);
    }

    /**
     * The names of the props of the page that are declared with one of the types.
     *
     * @param  class-string  $page
     * @param  list<class-string>  $types
     * @return list<string>
     */
    private function typedNamesOf(string $page, array $types): array
    {
        $names = [];

        foreach ($this->propsOf($page) as $property) {
            if ($this->isTyped($property, $types)) {
                $names[] = $property->name();
            }
        }

        return $names;
    }

    /**
     * Whether the prop is declared with one of the types, or with a type that is one.
     *
     * @param  ReflectedProperty  $property
     * @param  list<class-string>  $types
     * @return bool
     */
    private function isTyped(ReflectedProperty $property, array $types): bool
    {
        foreach ($property->type() as $type) {
            return array_any(
                $type->classNames(),
                fn (string $name): bool => class_exists($name) && $this->isOneOf($name, $types),
            );
        }

        return false;
    }

    /**
     * Whether the class is or extends one of the types.
     *
     * @param  class-string  $class
     * @param  list<class-string>  $types
     * @return bool
     */
    private function isOneOf(string $class, array $types): bool
    {
        return array_any($types, $this->reflectors->make($class)->is(...));
    }

    /**
     * The nearest class both pages are or extend; none when a page narrows its records to some of them, as its list then
     * holds others.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @return Option<Reflector<object>>
     */
    private function sharedClassOf(PageAddress $shown, PageAddress $destination): Option
    {
        $shownTypes = $this->reflectors->make($shown->page)->typeNames();
        $classes = $this->reflectors->make($destination->page)->classAndParents();

        $shared = array_find(
            $classes,
            static fn (Reflector $class): bool => in_array($class->name(), $shownTypes, true),
        );

        return Option::fromValue($shared)
            ->filterNot($this->isNarrowedOn($shown, ?))
            ->filterNot($this->isNarrowedOn($destination, ?));
    }

    /**
     * Whether both pages have the same address as far as it belongs to the class that gives the prop its value.
     *
     * @param  PageAddress  $shown
     * @param  PageAddress  $destination
     * @param  ReflectedProperty  $property
     * @param  Reflector<object>  $shared
     * @return bool
     */
    private function isSameOn(
        PageAddress $shown,
        PageAddress $destination,
        ReflectedProperty $property,
        Reflector $shared,
    ): bool {
        foreach ($this->classFilling($property, $shared) as $class) {
            $names = $this->families->routeValuesOf($class->name());

            return $shown->agreesWith($destination, $names);
        }

        return false;
    }

    /**
     * Whether the page has the prop as it is declared there; one that declares it again gives it another value.
     *
     * @param  class-string  $page
     * @param  ReflectedProperty  $property
     * @return bool
     */
    private function isDeclaredFor(string $page, ReflectedProperty $property): bool
    {
        $declarations = array_map(self::declarationOf(...), $this->propsOf($page));

        return in_array(self::declarationOf($property), $declarations, true);
    }

    /**
     * The prop with the class that declares it.
     */
    private static function declarationOf(ReflectedProperty $property): string
    {
        return "{$property->declaringClass()->name()}::{$property->name()}";
    }

    /**
     * The most general class that settles the value of the prop: the one that declares it, or the first below it that
     * fills in every method the declaring class leaves open and narrows the records no further; none when the shared class
     * still leaves one open, as the list layout does with what a page lists.
     *
     * @param  ReflectedProperty  $property
     * @param  Reflector<object>  $shared
     * @return Option<Reflector<object>>
     */
    private function classFilling(ReflectedProperty $property, Reflector $shared): Option
    {
        $declaringTypes = $property->declaringClass()->typeNames();

        $filled = array_filter(
            $shared->classAndParents(),
            static fn (Reflector $class): bool => $class->is($property->declaringClass()->name())
                && ! self::leavesOpen($class, $declaringTypes)
                && ! self::isNarrowedBelow($class, $shared),
        );

        return Option::fromValue(array_last($filled));
    }

    /**
     * Whether the class leaves a method open that one of the types declares.
     *
     * @param  Reflector<object>  $class
     * @param  list<class-string>  $types
     * @return bool
     */
    private static function leavesOpen(Reflector $class, array $types): bool
    {
        return array_any($class->methods(), static fn (ReflectedMethod $method): bool => $method->isAbstract()
            && in_array($method->declaringClass()->name(), $types, true));
    }

    /**
     * Whether the page at the address narrows the records of the class to some of them.
     *
     * @param  PageAddress  $address
     * @param  Reflector<object>  $class
     * @return bool
     */
    private function isNarrowedOn(PageAddress $address, Reflector $class): bool
    {
        $page = $this->reflectors->make($address->page);

        return self::isNarrowedBelow($class, $page);
    }

    /**
     * Whether the page, or a class between it and the one above it, narrows the records to some of them.
     *
     * @param  Reflector<object>  $above
     * @param  Reflector<object>  $page
     * @return bool
     */
    private static function isNarrowedBelow(Reflector $above, Reflector $page): bool
    {
        $sharedTypes = $above->typeNames();

        $scoped = array_filter(
            $page->classAndParents(),
            static fn (Reflector $class): bool => $class->hasAttribute(Scoped::class),
        );

        return array_any($scoped, static fn (Reflector $class): bool => ! in_array($class->name(), $sharedTypes, true));
    }
}

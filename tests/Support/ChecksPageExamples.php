<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Examples\ExampleAddress;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use Inertia\OptionalProp;
use Inertia\Testing\AssertableInertia;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Checks the example of a page, of the journal or of an extension.
 */
trait ChecksPageExamples
{
    /**
     * The values the frame around an example gives in place of the example.
     *
     * @var list<string>
     */
    private const array GIVEN_BY_FRAME = ['breadcrumbs', 'hasTopBar'];

    /**
     * Asserts that the example gives every value of its page in the type of the page and none too many, and that it opens,
     * alone and with each of its records.
     */
    protected function assertExampleFitsItsPage(PageExample $example): void
    {
        $page = Reflector::of($example::class)->attribute(ExampleOf::class)->page;

        foreach ($this->openingsOf($example) as $opened) {
            $shown = $opened->isDefined() ? $example->openedPage()->get() : $page;

            $this->assertSame([], $this->faultsOf($shown, $example->values($page::from(), $opened)));

            $this->get($this->addressOf($page, $opened))
                ->assertInertia(static fn (AssertableInertia $drawn) => $drawn->has('example.closeHref'));
        }
    }

    /**
     * The page alone, and the page with each of the records of the example open.
     *
     * @param  PageExample  $example
     * @return list<Option<string>>
     */
    private function openingsOf(PageExample $example): array
    {
        return [new None(), ...array_map(Some::create(...), $example->openedKeys())];
    }

    /**
     * @param  class-string<PageObject>  $page
     * @param  Option<string>  $opened
     * @return string
     */
    private function addressOf(string $page, Option $opened): string
    {
        $path = Reflector::of($page)->attribute(Route::class)->path;
        $addresses = $this->domain(ExampleAddress::class);

        return $opened
            ->map(static fn (string $key): string => $addresses->ofRecord($path, $key))
            ->getOrCall(static fn (): string => $addresses->findOf($path)->get());
    }

    /**
     * What the values lack, have too much or have of another type than the properties of the page.
     *
     * @param  class-string<PageObject>  $page
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    private function faultsOf(string $page, array $values): array
    {
        $faults = [];
        $names = [];

        foreach (Reflector::of($page)->properties() as $property) {
            $name = $property->name();

            if (! $this->isSent($property) || in_array($name, self::GIVEN_BY_FRAME, true)) {
                continue;
            }

            $names[] = $name;

            if (! array_key_exists($name, $values)) {
                $faults[] = "{$page} misses {$name}";
            } elseif (! $this->fits($property, $values[$name])) {
                $faults[] = "{$page} gets another type for {$name}: ".get_debug_type($values[$name]);
            }
        }

        foreach (array_diff(array_keys($values), $names) as $unknown) {
            $faults[] = "{$page} has no {$unknown}";
        }

        return $faults;
    }

    /**
     * Whether the browser gets the property with the page.
     */
    private function isSent(ReflectedProperty $property): bool
    {
        if (! $property->isPublic() || $property->isStatic() || $property->isMarkedWith(Hidden::class)) {
            return false;
        }

        return ! in_array(OptionalProp::class, $this->classesOf($property), true);
    }

    /**
     * Whether the property may hold the value.
     */
    private function fits(ReflectedProperty $property, mixed $value): bool
    {
        return $property->type()
            ->map(static fn (DeclaredType $type): bool => $type->accepts($value))
            ->getOrElse(true);
    }

    /**
     * @return list<string>
     */
    private function classesOf(ReflectedProperty $property): array
    {
        return $property->type()->map(static fn (DeclaredType $type): array => $type->classNames())->getOrElse([]);
    }
}

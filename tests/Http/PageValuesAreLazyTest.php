<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\ReflectorFactory;
use App\Http\AppContext\AppContextData;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Controllers\RenderPageController;
use App\Http\Live\LateOptionalValue;
use Illuminate\Routing\Router;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Every value a page sends is in a closure, whichever class or trait it comes from, so a reload that does not name it
 * never works it out.
 */
#[WalkerTest]
final class PageValuesAreLazyTest extends EngineTestCase
{
    /**
     * The types that hold a closure.
     */
    private const array CLOSURE_TYPES = [
        ClosureLazy::class,
        LiveProp::class,
        ScrollProp::class,
        OnceProp::class,
        AlwaysProp::class,
        OptionalProp::class,
        DeferProp::class,
        LateOptionalValue::class,
    ];

    public function test_every_property_of_every_page_is_in_a_closure(): void
    {
        $pages = [];

        foreach ($this->domain(Router::class)->getRoutes() as $route) {
            $pages[] = $route->defaults[RenderPageController::PAGE] ?? AppContextData::class;
        }

        $this->assertSame([], $this->plainPropertiesOf(array_unique($pages)));
    }

    public function test_every_value_the_domains_share_with_each_page_is_in_a_closure(): void
    {
        $this->actor();

        $shared = [AppContextData::class];

        foreach ($this->domain(Journal::class)->domains()->implementing(SharedPropsProvider::class)->make() as $domain) {
            foreach ($domain->sharedProps() as $value) {
                $shared[] = is_string($value) ? $value : $value::class;
            }
        }

        $this->assertSame([], $this->plainPropertiesOf($shared));
    }

    /**
     * The properties of the classes that a browser is sent without a closure, each named with its class.
     *
     * @param  array<array-key, class-string>  $classes
     * @return list<string>
     */
    private function plainPropertiesOf(array $classes): array
    {
        $reflectors = $this->domain(ReflectorFactory::class);
        $plain = [];

        foreach ($classes as $class) {
            foreach ($reflectors->make($class)->properties() as $property) {
                if (self::isPlain($property)) {
                    $plain[] = "{$class}::\${$property->name()}";
                }
            }
        }

        return $plain;
    }

    /**
     * Whether the browser is sent the property and its type holds no closure.
     */
    private static function isPlain(ReflectedProperty $property): bool
    {
        if (! $property->isPublic() || $property->isStatic() || $property->isMarkedWith(Hidden::class)) {
            return false;
        }

        $types = $property->type()
            ->map(static fn (DeclaredType $type): array => $type->classNames())
            ->getOrElse([]);

        return array_intersect($types, self::CLOSURE_TYPES) === [];
    }
}

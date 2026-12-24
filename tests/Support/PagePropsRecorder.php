<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Reflection\Reflector;
use App\Http\Pages\PageObject;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Support\Arrayable;
use Inertia\AlwaysProp;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\Response;
use Inertia\ResponseFactory;
use Inertia\ScrollProp;
use Override;

use function Illuminate\Support\enum_value;

/**
 * Inertia's factory, which also notes each value a page hands over ready made instead of in a closure, and each closure
 * that is run for an answer.
 */
final class PagePropsRecorder extends ResponseFactory
{
    /**
     * Inertia's types, each with the property that holds its closure.
     */
    private const array CLOSURE_HOLDERS = [
        LiveProp::class => 'value',
        ScrollProp::class => 'value',
        OnceProp::class => 'callback',
        AlwaysProp::class => 'value',
        OptionalProp::class => 'callback',
        DeferProp::class => 'callback',
    ];

    /**
     * The names of the ready made values, each with its page.
     *
     * @var list<string>
     */
    public array $readyMade = [];

    /**
     * The names of the props whose closure ran since the last page was handed over.
     *
     * @var list<string>
     */
    public array $read = [];

    /**
     * The names of the props of the last page, each with its type.
     *
     * @var array<string, class-string>
     */
    public array $types = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function render($component, $props = []): Response
    {
        $isPage = $props instanceof PageObject;
        $page = $isPage ? $props::class : strval(enum_value($component));
        $values = match (true) {
            $props instanceof Arrayable => $props->toArray(),
            is_array($props) => $props,
            default => get_object_vars($props),
        };

        $this->read = [];
        $this->types = [];

        foreach ($values as $name => $value) {
            $values[$name] = $this->watched($name, $value);

            if ($isPage && ! is_object($value)) {
                $this->readyMade[] = "{$page}::\${$name}";
            }

            if (is_object($value)) {
                $this->types[$name] = $value::class;
            }
        }

        return parent::render($component, $values);
    }

    /**
     * The value whose closure notes that it runs.
     */
    private function watched(string $name, mixed $value): mixed
    {
        if ($value instanceof Closure) {
            return $this->noting($name, $value);
        }

        foreach (self::CLOSURE_HOLDERS as $type => $holder) {
            if (! $value instanceof $type) {
                continue;
            }

            $property = Reflector::of($type)->property($holder);
            $held = $property->readFrom($value);

            if (! $held instanceof Closure) {
                $this->readyMade[] = "{$name} in {$type}";

                continue;
            }

            $property->writeTo($value, $this->noting($name, $held));
        }

        return $value;
    }

    /**
     * The closure, noted under the name each time it runs.
     */
    private function noting(string $name, Closure $read): Closure
    {
        return function () use ($name, $read): mixed {
            $this->read[] = $name;

            return Container::getInstance()->call($read);
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Reflection\Reflector;
use Illuminate\Http\Request;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Inertia\ResponseFactory;
use Inertia\ScrollProp;

/**
 * Reads which values of a page an action changed, for the page it goes back to and for another one it goes to.
 */
final readonly class ChangedValueReader
{
    /**
     * The types of values the browser has already or reads by itself: a list it scrolls, one it gets once, and those it
     * requests later.
     */
    private const array KEPT_TYPES = [ScrollProp::class, OnceProp::class, OptionalProp::class, DeferProp::class];

    public function __construct(private ResponseFactory $inertia, private Request $request) {}

    /**
     * The names of the values the page sends after the action, those every page shares among them.
     *
     * @param  string  $component
     * @param  array<string, mixed>  $values
     * @param  PageChange  $change
     * @return list<string>
     */
    public function changedNamesOf(string $component, array $values, PageChange $change): array
    {
        $all = [...$this->sharedValuesOn($component), ...$values];

        return array_keys(array_filter($all, self::isChanged(?, $change)));
    }

    /**
     * The names of the values the page sends to the one that goes back to it: those whose events the action raised.
     *
     * @param  string  $component
     * @param  array<string, mixed>  $values
     * @param  PageChange  $change
     * @return list<string>
     */
    public function reachedNamesOf(string $component, array $values, PageChange $change): array
    {
        $all = [...$this->sharedValuesOn($component), ...$values];

        return array_keys(array_filter($all, self::isReached(?, $change)));
    }

    /**
     * Whether an event of the value was raised by the action.
     */
    private static function isReached(mixed $value, PageChange $change): bool
    {
        $isLive = $value instanceof LiveProp || self::isLiveOnce($value);

        return $isLive && $value->isLive() && $change->reach($value);
    }

    /**
     * Whether the action may have changed the value.
     */
    private static function isChanged(mixed $value, PageChange $change): bool
    {
        if ($value instanceof LiveProp || self::isLiveOnce($value)) {
            return $change->reach($value);
        }

        return ! is_object($value) || ! array_any(self::KEPT_TYPES, Reflector::matchesType($value::class, ?));
    }

    /**
     * Whether the browser gets the value once and again after its events.
     *
     * @phpstan-assert-if-true OnceProp $value
     *
     * @param  mixed  $value
     * @return bool
     */
    private static function isLiveOnce(mixed $value): bool
    {
        return $value instanceof OnceProp && $value->isLive();
    }

    /**
     * The values every page has, by their names.
     *
     * @param  string  $component
     * @return array<string, mixed>
     */
    private function sharedValuesOn(string $component): array
    {
        $context = new RenderContext($component, $this->request);
        $values = [];

        foreach ($this->inertia->getShared() as $name => $shared) {
            if ($shared instanceof ProvidesInertiaProperties) {
                $values = [...$values, ...$shared->toInertiaProperties($context)];

                continue;
            }

            $values[$name] = $shared;
        }

        return $values;
    }
}

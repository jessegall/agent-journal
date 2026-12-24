<?php

declare(strict_types=1);

namespace App\Http\Live;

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
 * Reads which props of a page an action changed: the live ones that follow what it raised, and every value that says of
 * itself neither when it changes nor when it is read.
 */
final readonly class ChangedPropReader
{
    /**
     * The types of props the browser has already or reads by itself: a list it scrolls, one it gets once, and those it
     * asks for later.
     */
    private const array KEPT_TYPES = [ScrollProp::class, OnceProp::class, OptionalProp::class, DeferProp::class];

    public function __construct(private ResponseFactory $inertia, private Request $request) {}

    /**
     * The names of the props the page sends after the action, those every page shares among them.
     *
     * @param  string  $component
     * @param  array<string, mixed>  $props
     * @param  ActionChanges  $changes
     * @return list<string>
     */
    public function changedNamesOf(string $component, array $props, ActionChanges $changes): array
    {
        $all = [...$this->sharedProps($component), ...$props];
        $changed = array_filter($all, static fn (mixed $value): bool => self::isChanged($value, $changes));

        return array_keys($changed);
    }

    /**
     * Whether the action may have changed the value.
     */
    private static function isChanged(mixed $value, ActionChanges $changes): bool
    {
        if ($value instanceof LiveProp) {
            return $changes->reach($value);
        }

        return ! array_any(self::KEPT_TYPES, static fn (string $type): bool => $value instanceof $type);
    }

    /**
     * The props every page has, by their names.
     *
     * @return array<string, mixed>
     */
    private function sharedProps(string $component): array
    {
        $context = new RenderContext($component, $this->request);
        $props = [];

        foreach ($this->inertia->getShared() as $name => $shared) {
            $props = $shared instanceof ProvidesInertiaProperties
                ? [...$props, ...$shared->toInertiaProperties($context)]
                : [...$props, $name => $shared];
        }

        return $props;
    }
}

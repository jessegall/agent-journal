<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tests\Architecture\Support\VueAttribute;

/**
 * One value an extracted component is given where it is used: a prop, or a listener to an event it emits.
 */
final readonly class ComponentValue
{
    /**
     * The property.
     */
    public const string PROPERTY = 'property';

    /**
     * The event.
     */
    public const string EVENT = 'event';

    /**
     * The classes.
     */
    public const string CLASSES = 'classes';

    /**
     * @param  self::*  $role
     * @param  non-empty-list<string>  $names  the names it may have, the best first
     * @param  string  $type  its type in TypeScript, for an event that of what it hands on
     * @param  list<VueAttribute|null>  $given  what each place gives it, in the order of the places; none where it gives nothing
     */
    public function __construct(
        public string $role,
        public array $names,
        public string $type,
        public array $given,
    ) {}

    /**
     * @return bool
     */
    public function isEvent(): bool
    {
        return $this->role === self::EVENT;
    }

    /**
     * Whether a place may leave the value out.
     */
    public function isOptional(): bool
    {
        return in_array(null, $this->given, true);
    }
}

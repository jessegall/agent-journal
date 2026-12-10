<?php

declare(strict_types=1);

namespace App\Deprecated\States\Declarations;

use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Declarations\StateMethod;

/**
 * A checked subscription to one concrete application event.
 *
 * @deprecated
 */
final readonly class StateEventDeclaration
{
    /**
     * @param  class-string<Event>  $event
     */
    public function __construct(
        public string $event,
        public StateMethod $method,
        public string $owner,
        public string $stateType,
    ) {}

    public function cacheEntry(): string
    {
        return implode('|', [
            $this->event,
            $this->stateType,
            $this->method->stateClass,
            $this->method->declaringClass,
            $this->method->name,
            $this->owner,
        ]);
    }
}

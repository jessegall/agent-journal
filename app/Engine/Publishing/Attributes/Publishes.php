<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Attributes;

use Attribute;

/**
 * The events of a domain after which agents may get other files, such as a changed skill.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Publishes
{
    /**
     * @var list<class-string>
     */
    public array $events;

    /**
     * @param  class-string  ...$events
     */
    public function __construct(string ...$events)
    {
        $this->events = array_values($events);
    }
}

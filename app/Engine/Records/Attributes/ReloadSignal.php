<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;

/**
 * Names the event groups that change what a class shows, such as a record in its list and reader or a card, so an open
 * page reads it again after each of them.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ReloadSignal
{
    /**
     * The event groups, each by its class.
     *
     * @var list<class-string>
     */
    public array $groups;

    /**
     * @param  class-string  ...$groups
     */
    public function __construct(string ...$groups)
    {
        $this->groups = array_values($groups);
    }
}

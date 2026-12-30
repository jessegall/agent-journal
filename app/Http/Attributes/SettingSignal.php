<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use Attribute;

/**
 * Names the event groups that change the settings of a record, for one whose other events never do. Without it every
 * event of the record may change them.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SettingSignal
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

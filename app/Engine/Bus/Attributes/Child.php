<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Bus\Attributes\Concerns\AccessesCommandProperty;
use App\Engine\Bus\Command;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\DomainModel;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use Attribute;

/**
 * Marks a command's property as the id of a child, which the bus finds and locks under the command's root target.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Child implements PropertyAttribute
{
    use AccessesCommandProperty;

    /**
     * @param  class-string<ChildModel>  $class
     */
    public function __construct(public readonly string $class) {}

    /**
     * The child the property's id names under the root, loaded and locked.
     */
    public function childIn(Command $command, DomainModel $root): ChildModel
    {
        return $this->class::findLockedUnder($root, $this->valueIn($command));
    }
}

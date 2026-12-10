<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Domains\ChildModel;
use Attribute;

/**
 * Marks a command's property as the id of a child, which the bus finds through the root the command targets.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Child
{
    /**
     * @param  class-string<ChildModel>  $class
     */
    public function __construct(public string $class) {}
}

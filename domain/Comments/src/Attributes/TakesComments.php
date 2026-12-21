<?php

declare(strict_types=1);

namespace Domain\Comments\Attributes;

use Attribute;

/**
 * Says that the records of a model take comments, so their menu offers Comment: among its leading actions, or below them.
 * A model whose text can be commented on takes them on words of that text too.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TakesComments
{
    public function __construct(public bool $isLeading = false, public bool $isOnText = false) {}
}

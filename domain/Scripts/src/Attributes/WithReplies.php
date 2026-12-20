<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use Attribute;

/**
 * A type of actor that reads the answer to its own hook call, so a script can write to it there.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WithReplies {}

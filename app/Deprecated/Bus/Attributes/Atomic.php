<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes;

use Attribute;

/**
 * Marks a handler that runs other commands as steps of its own action. The handler and those commands are one unit.
 * When one of them fails, everything is rolled back.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Atomic {}

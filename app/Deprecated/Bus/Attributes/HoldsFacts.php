<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes;

use Attribute;

/**
 * Marks a handler whose facts are held until it returns, then sent together to the transaction's listeners, so a
 * listener sees every change of the action at once, such as a task and its run both finished.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HoldsFacts {}

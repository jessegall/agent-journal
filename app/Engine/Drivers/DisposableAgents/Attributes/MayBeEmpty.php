<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Attributes;

use Attribute;

/**
 * Lets a text of a disposable agent's reply be empty.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class MayBeEmpty {}

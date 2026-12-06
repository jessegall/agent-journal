<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use Attribute;

/**
 * Marks a command handler that still starts a query on a model itself, so the development check lets it run. The
 * mark comes off when the handler reads through a resolver or a relationship.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class QueriesModelDirectly {}

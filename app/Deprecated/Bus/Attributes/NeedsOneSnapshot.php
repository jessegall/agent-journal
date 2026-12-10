<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes;

use Attribute;

/**
 * Every read sees the database as it was at the command's first query. If the command tries to write a row another
 * transaction changed since then, PostgreSQL refuses the write and the bus retries the whole command.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class NeedsOneSnapshot {}

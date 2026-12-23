<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;

/**
 * Says of an event group that pages hear its events only at the records they happened in, never as a whole. For a group
 * whose events come so often that every open page would be told of each, while nearly none shows it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class HeardInPlace {}

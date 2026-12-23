<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;

/**
 * Says of an event group that it is broadcast only at the records its events happened in, never as a whole. For a group
 * whose events come so often that every open page would get each one, while nearly none shows it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RecordScoped {}

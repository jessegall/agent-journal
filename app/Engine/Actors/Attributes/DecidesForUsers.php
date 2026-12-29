<?php

declare(strict_types=1);

namespace App\Engine\Actors\Attributes;

use Attribute;

/**
 * Says that a policy also decides for users, such as one that keeps something for the owners of the journal.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DecidesForUsers {}

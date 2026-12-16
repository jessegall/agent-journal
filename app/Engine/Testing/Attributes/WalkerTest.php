<?php

declare(strict_types=1);

namespace App\Engine\Testing\Attributes;

use Attribute;

/**
 * Marks the automatic walker of the terminal menus, the one test that proves many screens at once and so names no single
 * subject.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WalkerTest {}

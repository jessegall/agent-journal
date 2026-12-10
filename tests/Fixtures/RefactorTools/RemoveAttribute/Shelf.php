<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveAttribute;

use Tests\Fixtures\RefactorTools\RemoveAttribute\Support\Kept;
use Tests\Fixtures\RefactorTools\RemoveAttribute\Support\Marked;

/**
 * A class carrying the attribute the tool takes off, beside one it keeps.
 */
#[Marked(Shelf::class)]
#[Kept]
final class Shelf {}

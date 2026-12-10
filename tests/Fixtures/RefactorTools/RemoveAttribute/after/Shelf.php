<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveAttribute;

use Tests\Fixtures\RefactorTools\RemoveAttribute\Support\Kept;

/**
 * A class carrying the attribute the tool takes off, beside one it keeps.
 */
#[Kept]
final class Shelf {}

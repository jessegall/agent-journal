<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveInterface;

use Tests\Fixtures\RefactorTools\RemoveInterface\Support\Dropped;
use Tests\Fixtures\RefactorTools\RemoveInterface\Support\Kept;

/**
 * A class implementing the interface the tool takes off, beside one it keeps.
 */
final class Crate implements Kept, Dropped {}

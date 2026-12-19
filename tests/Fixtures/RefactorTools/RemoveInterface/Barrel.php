<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveInterface;

use Tests\Fixtures\RefactorTools\RemoveInterface\Support\Dropped;
use Tests\Fixtures\RefactorTools\RemoveInterface\Support\Kept;
use Tests\Fixtures\RefactorTools\RemoveInterface\Support\Unused;

/**
 * A class implementing two interfaces the tool takes off, beside one it keeps.
 */
final class Barrel implements Kept, Dropped, Unused {}

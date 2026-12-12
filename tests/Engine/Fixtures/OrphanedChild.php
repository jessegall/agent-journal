<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

/**
 * A class whose parent no longer exists, as old code is after its parent was deleted: PHP cannot load it.
 */
final class OrphanedChild extends DeletedParent {}

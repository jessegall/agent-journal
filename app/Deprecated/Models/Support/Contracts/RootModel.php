<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Contracts;

/**
 * A model that is addressed by its own id, has a life of its own and is where the lock is taken for everything under
 * it. Only a root model has a resolver; every other model is read through the root it belongs to.
 *
 * @deprecated
 */
interface RootModel {}

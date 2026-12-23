<?php

declare(strict_types=1);

namespace App\Engine\Pruning\Contracts;

use App\Engine\Domains\DomainModel;
use App\Engine\Domains\ModelQuery;

/**
 * A model whose table grows by itself, so only its newest records are kept. It names the setting that holds how many
 * with KeepsNewest, and its domain registers it among its extensions.
 */
interface Prunable
{
    /**
     * The records that may be deleted once there are more than are kept, the newest first. A record that something still
     * needs is never among them, and is kept beside the others.
     *
     * @return ModelQuery<covariant DomainModel>
     */
    public function prunable(): ModelQuery;
}

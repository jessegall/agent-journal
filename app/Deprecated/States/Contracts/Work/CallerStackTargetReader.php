<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\States\Data\StackTarget;

/**
 * @deprecated
 */
interface CallerStackTargetReader
{
    /**
     * @return list<StackTarget>
     */
    public function ofCaller(): array;
}

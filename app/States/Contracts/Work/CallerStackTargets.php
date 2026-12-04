<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\States\Data\StackTarget;

interface CallerStackTargets
{
    /**
     * @return list<StackTarget>
     */
    public function ofCaller(): array;
}

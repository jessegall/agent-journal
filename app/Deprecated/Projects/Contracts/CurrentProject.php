<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Contracts;

use App\Deprecated\Projects\Dtos\ProjectSelection;

/**
 * The projects this request reads, answered from who acts.
 *
 * @deprecated
 */
interface CurrentProject
{
    /**
     * The selection every project-owned read is filtered by now.
     */
    public function selection(): ProjectSelection;
}

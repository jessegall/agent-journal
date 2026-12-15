<?php

declare(strict_types=1);

namespace App\Http\Support\Contracts;

use App\Engine\Projects\Models\ScratchVolume;
use App\Http\Data\DeletionData;

/**
 * Reads what would be lost with the files an agent keeps in its own folder, also after the agent is deleted.
 */
interface AgentFilesDeletionReader
{
    /**
     * Every file and folder in it, and the Delete that agrees to lose exactly those.
     */
    public function deletionOf(ScratchVolume $scratch): DeletionData;
}

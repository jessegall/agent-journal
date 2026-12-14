<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\InstructionPreviewData;

/**
 * What one domain adds to the preview of an agent's instructions, such as a way to edit a file of its project.
 */
interface InstructionPreviewExtension
{
    /**
     * The agent's preview with this domain's part added.
     */
    public function addTo(InstructionPreviewData $preview, Actor $agent): InstructionPreviewData;
}

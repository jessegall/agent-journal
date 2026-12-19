<?php

declare(strict_types=1);

namespace App\Http\Instructions\Contracts;

use App\Engine\Options\Option;
use App\Http\Data\InstructionPreviewData;

/**
 * The preview of exactly what an agent reads, from the same composer its turns read; it changes and saves nothing.
 */
interface InstructionPreviewReader
{
    /**
     * What the agent the reload names reads, or the first of them, among the agents to choose from; none without agents.
     *
     * @param  list<string>  $actorIds
     * @return Option<InstructionPreviewData>
     */
    public function previewAmong(array $actorIds): Option;
}

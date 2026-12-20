<?php

declare(strict_types=1);

namespace Domain\Instructions\Contracts;

use App\Http\Data\EditorDetailData;

/**
 * Says which groups of agents get an instruction, each as a switch beside its text. Without one, every agent gets it.
 */
interface InstructionAudience
{
    /**
     * A switch for each group, on while its agents get the instruction with the key.
     *
     * @param  string  $instructionKey
     * @return list<EditorDetailData>
     */
    public function switchesFor(string $instructionKey): array;
}

<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Instructions\Models\UserInstruction;
use Override;

/**
 * The request of a page about one piece of instructions.
 */
final class InstructionRequest extends RecordRequest
{
    /**
     * The piece the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): UserInstruction
    {
        return UserInstruction::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the piece's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'instruction';
    }
}

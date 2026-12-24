<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Requests;

use App\Http\Requests\WrittenTextRequest;
use Domain\Instructions\Models\UserInstruction;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one piece of instructions.
 */
#[Scoped]
class InstructionRequest extends WrittenTextRequest
{
    /**
     * The piece the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): UserInstruction
    {
        return once(fn (): UserInstruction => UserInstruction::reachableQuery()->findOrFail($this->recordId()));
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

<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Machines\Enums\ProgramSystem;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A terminal that fetches the program that reads a linked folder, by the address the journal signed for it.
 */
#[Scoped]
final class ShowFilesProgramRequest extends FormRequest
{
    /**
     * Whether the journal made the address, for this system and not too long ago.
     */
    public function authorize(): bool
    {
        return $this->hasValidRelativeSignature();
    }

    /**
     * The system the program runs on.
     */
    public function system(): ProgramSystem
    {
        return ProgramSystem::tryFrom((string) $this->route('system')) ?? abort(404);
    }
}

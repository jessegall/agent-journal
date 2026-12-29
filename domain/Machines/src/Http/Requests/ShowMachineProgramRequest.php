<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use Domain\Machines\Enums\ProgramSystem;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the program of a line, built for one system.
 */
#[Scoped]
final class ShowMachineProgramRequest extends MachineLineRequest
{
    /**
     * The system in the address; an unknown one is a page that does not exist.
     */
    public function system(): ProgramSystem
    {
        return ProgramSystem::tryFrom((string) $this->route('system')) ?? abort(404);
    }
}

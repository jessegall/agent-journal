<?php

declare(strict_types=1);

namespace Domain\Machines\Contracts;

use App\Engine\Options\Option;
use Domain\Machines\Dto\SealedProgram;
use Domain\Machines\Support\SealedPrograms;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The program a new line offers.
 */
#[Scoped]
#[Bind(SealedPrograms::class)]
interface SealedProgramSource
{
    /**
     * The release this journal names, once its seal held; none while the journal does not have it.
     *
     * @return Option<SealedProgram>
     */
    public function sealed(): Option;

    /**
     * Asks for the release this journal names, for a journal that does not have it; a refused one only after a pause.
     */
    public function fetch(): void;

    /**
     * Asks for the release again at once, as a person does.
     */
    public function fetchAgain(): void;

    /**
     * Whether the last fetch of the release was refused and none is under way.
     */
    public function isRefused(): bool;
}

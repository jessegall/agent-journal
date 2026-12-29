<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;
use Domain\Machines\Enums\ProgramSystem;

/**
 * A release of the program whose seal holds: its version, and for each system the file and its SHA-256.
 */
final class SealedProgram extends JournalDto
{
    /**
     * @param  string  $version
     * @param  array<string, string>  $digests  by the value of each ProgramSystem
     * @param  array<string, string>  $files  the path of each file, by the same values
     */
    public function __construct(
        public readonly string $version,
        public readonly array $digests,
        public readonly array $files,
    ) {}

    /**
     * The SHA-256 of the file of the system, as the journal worked it out itself.
     */
    public function digestOf(ProgramSystem $system): string
    {
        return $this->digests[$system->value];
    }

    /**
     * Where the file of the system lies.
     */
    public function fileOf(ProgramSystem $system): string
    {
        return $this->files[$system->value];
    }
}

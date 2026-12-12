<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\StudlyCaseMapper;

/**
 * Where a command run inside a container stands, as the Engine API inspects it: still running, or its exit code.
 */
#[MapInputName(StudlyCaseMapper::class)]
final class ExecState extends JournalDto
{
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        public readonly int|null $exitCode = null,
    ) {}

    /**
     * Whether the command ended and Docker reports its exit code.
     *
     * @phpstan-assert-if-true !null $this->exitCode
     *
     * @return bool
     */
    public function hasExited(): bool
    {
        return ! $this->isRunning && $this->exitCode !== null;
    }
}

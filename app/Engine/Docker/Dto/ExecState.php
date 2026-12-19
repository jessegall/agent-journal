<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\StudlyCaseMapper;

/**
 * Where a command run inside a container stands, as the Engine API inspects it: still running, or its exit code.
 */
#[MapInputName(StudlyCaseMapper::class)]
final class ExecState extends JournalDto
{
    /**
     * @param  bool  $isRunning
     * @param  Option<int>  $exitCode
     */
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        public readonly Option $exitCode = new None(),
    ) {}

    /**
     * Whether the command ended and Docker reports its exit code.
     */
    public function hasExited(): bool
    {
        return ! $this->isRunning && $this->exitCode->isDefined();
    }
}

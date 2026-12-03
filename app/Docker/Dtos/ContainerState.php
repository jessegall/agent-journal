<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * A container's state as Docker inspects it: whether it runs, and the code it exited with once it stopped.
 */
final class ContainerState extends Dto
{
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        #[MapInputName('ExitCode')]
        public readonly int $exitCode,
        #[MapInputName('Status')]
        public readonly string $status,
    ) {}

    /**
     * Whether Docker made the container but nothing ever started it.
     */
    public function isCreatedOnly(): bool
    {
        return $this->status === 'created';
    }
}

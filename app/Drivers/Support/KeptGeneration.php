<?php

declare(strict_types=1);

namespace App\Drivers\Support;

use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\Dtos\DriverContext;

/**
 * One running generation the driver owner holds: the provider's stdio, its protocol and context, its container, and the
 * turn it runs now, if any.
 */
final class KeptGeneration
{
    private string|null $turnId = null;

    public function __construct(
        public readonly DriverProtocol $protocol,
        public readonly DriverContext $context,
        public readonly LineSocket $stdio,
        public readonly string $containerId,
    ) {}

    /**
     * The generation takes the turn: its prompt is written to the provider.
     */
    public function take(string $turnId, string $prompt): void
    {
        $this->turnId = $turnId;
        $input = $this->protocol->prompt($prompt, $this->context);
        $this->stdio->writeLine($input->line);
    }

    /**
     * The turn it ran ended.
     */
    public function release(): void
    {
        $this->turnId = null;
    }

    /**
     * The turn it runs now, if any.
     */
    public function turnId(): string|null
    {
        return $this->turnId;
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Support;

use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Exceptions\LineSocketLost;
use App\Deprecated\Sessions\Data\TurnFailure;
use PhpOption\None;
use PhpOption\Option;
use SensitiveParameter;
use App\Deprecated\Drivers\Support\TurnThinkingBuffer;
use App\Deprecated\Drivers\Support\LineSocket;

/**
 * One running generation the driver owner holds: the provider's stdio, its protocol and context, its container, and the
 * turn it runs now, if any.
 *
 * @deprecated
 */
final class KeptGeneration
{
    private string|null $turnId = null;

    /**
     * The provider's id of the turn it runs, as its prompt-accepted frame named it.
     */
    private string $providerTurnId = '';

    private TurnThinkingBuffer $thinking;

    /**
     * @param  Option<list<string>>  $secrets  every secret the provider's container holds, none when they are unknown
     */
    public function __construct(
        public readonly ContainerDriver $protocol,
        public readonly DriverContext $context,
        public readonly LineSocket $stdio,
        public readonly string $containerId,
        #[SensitiveParameter]
        private readonly Option $secrets,
    ) {
        $this->thinking = TurnThinkingBuffer::of(None::create());
    }

    /**
     * The generation takes the turn: its prompt is written to the provider.
     */
    public function take(string $turnId, string $prompt): void
    {
        $this->turnId = $turnId;
        $this->thinking = TurnThinkingBuffer::of($this->secrets);
        $input = $this->protocol->prompt($prompt, $this->context);
        $this->stdio->writeLine($input->line);
    }

    /**
     * The provider took the prompt of the turn it runs, under its own id for the turn.
     */
    public function accept(string $providerTurnId): void
    {
        $this->providerTurnId = $providerTurnId;
    }

    /**
     * Asks the provider to stop the turn it runs.
     *
     * @throws LineSocketLost when the provider no longer reads
     */
    public function interrupt(): void
    {
        $input = $this->protocol->interrupt($this->context, $this->providerTurnId);
        $this->stdio->writeLine($input->line);
    }

    /**
     * The turn it ran ended.
     */
    public function release(): void
    {
        $this->turnId = null;
        $this->providerTurnId = '';
    }

    /**
     * How the turn it runs failed when the provider was lost: as the failure says once the provider took its prompt,
     * of unknown outcome before, as the prompt was written but may never have run.
     */
    public function lostTurnFailure(TurnFailure $failure): TurnFailure
    {
        if ($this->providerTurnId === '') {
            return $failure->asOutcomeUnknown();
        }

        return $failure;
    }

    /**
     * The thinking of the turn it runs now.
     */
    public function thinking(): TurnThinkingBuffer
    {
        return $this->thinking;
    }

    /**
     * The turn it runs now, if any.
     */
    public function turnId(): string|null
    {
        return $this->turnId;
    }
}

<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Drivers\Dtos\DriverContext;
use App\Drivers\Dtos\DriverFrame;
use App\Drivers\Dtos\DriverInput;

/**
 * A container driver that can be kept between turns: one provider process reads its input as JSON lines on stdin and
 * writes its output as JSON lines on stdout, and the driver says what those lines are. Only a driver that declares this
 * runs kept; every other runs a container per turn.
 */
interface DriverProtocol extends ContainerDriver
{
    /**
     * Whether the protocol is qualified to take real turns; one that is only recorded never takes one.
     */
    public function takesKeptTurns(): bool;

    /**
     * The provider's command for one generation, run with its stdin and stdout on the driver's socket.
     *
     * @return list<string>
     */
    public function protocolCommand(DriverContext $context): array;

    /**
     * The lines that open the provider's session, answered by a ready frame that names it.
     *
     * @return list<DriverInput>
     */
    public function open(DriverContext $context): array;

    /**
     * The line that hands the provider a turn's prompt.
     */
    public function prompt(string $prompt, DriverContext $context): DriverInput;

    /**
     * What one line the provider wrote means; a line of no interest to the journal means nothing.
     *
     * @return list<DriverFrame>
     */
    public function receive(string $line, DriverContext $context): array;

    /**
     * The line that asks the provider to stop the turn it runs, named as its prompt-accepted frame named it.
     */
    public function interrupt(DriverContext $context, string $providerTurnId): DriverInput;
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Contracts;

use App\Engine\Docker\Contracts\DockerImage;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Dtos\DriverFrame;
use App\Deprecated\Drivers\Dtos\DriverInput;
use App\Deprecated\Drivers\Contracts\AgentDriver;

/**
 * A driver whose runs are containers of its own image, started by the journal and kept between turns: one provider
 * process reads its input as JSON lines on stdin and writes its output as JSON lines on stdout, and the driver says
 * what those lines are.
 *
 * @deprecated
 */
interface ContainerDriver extends AgentDriver, DockerImage
{
    public const string ACCOUNT_FOLDER = '/journal-account';

    /**
     * The file in the container where the driver keeps its account credentials.
     */
    public function credentialsFile(): string;

    /**
     * The folder in the container where the driver reads its skills.
     */
    public function skillsFolder(): string;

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

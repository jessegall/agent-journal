<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Docker\Contracts\DockerImage;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Values\AgentRun;

/**
 * What an agent runs as, its driver: its Dockerfile holds only the driver's own steps, which go into the base agent
 * Dockerfile at its driver marker; it says how it runs one message with a model and an effort, and where
 * it reads its login.
 */
interface AgentDriver extends DockerImage
{
    /**
     * The driver's key, such as claude, which accounts and agents record it by.
     */
    public function key(): string;

    /**
     * The driver's name as the owner reads it.
     */
    public function label(): string;

    /**
     * The address of the driver's mark, its product's own logo.
     */
    public function markUrl(): string;

    /**
     * How the mark is drawn.
     */
    public function markTone(): MarkTone;

    /**
     * What the owner pastes to log an account of this driver in, such as a setup token or an API key.
     */
    public function loginLabel(): string;

    /**
     * The contents of the driver's login file for the pasted login.
     */
    public function loginFileOf(string $login): string;

    /**
     * The command line that runs the driver on the run's message, with its model and effort.
     *
     * @return list<string>
     */
    public function command(AgentRun $run): array;

    /**
     * Where in the container the driver reads its account's login, which the account's own file is mounted over.
     */
    public function credentialsFile(): string;

    /**
     * Where in the container the driver finds its skills, one folder per skill holding its SKILL.md.
     */
    public function skillsFolder(): string;
}

<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Docker\Contracts\DockerImage;
use App\Drivers\Dtos\AgentRun;

/**
 * A driver whose runs are containers of its own image, started by the journal.
 */
interface ContainerDriver extends AgentDriver, DockerImage
{
    public const string ACCOUNT_FOLDER = '/journal-account';

    /**
     * @return list<string>
     */
    public function command(AgentRun $run): array;

    /**
     * The file in the container where the driver keeps its account credentials.
     */
    public function credentialsFile(): string;

    /**
     * The folder in the container where the driver reads its skills.
     */
    public function skillsFolder(): string;
}

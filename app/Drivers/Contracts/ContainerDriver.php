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

    public function credentialsFile(): string;

    public function skillsFolder(): string;
}

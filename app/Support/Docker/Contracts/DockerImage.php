<?php

declare(strict_types=1);

namespace App\Support\Docker\Contracts;

/**
 * An image Docker builds: its name and the Dockerfile it is built from.
 */
interface DockerImage
{
    /**
     * The name the image is built under, such as journal-agent-claude-code.
     */
    public function name(): string;

    /**
     * The path of the Dockerfile the image is built from.
     */
    public function dockerfile(): string;
}

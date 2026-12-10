<?php

declare(strict_types=1);

namespace App\Engine\Docker\Contracts;

/**
 * An image Docker builds: its name and the Dockerfile it is built from.
 *
 * @deprecated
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

    /**
     * The Dockerfile's own name, without its folder, as a build names it inside its context.
     */
    public function dockerfileName(): string;

    /**
     * The folder the Dockerfile lies in, sent as the build's context.
     */
    public function contextFolder(): string;
}

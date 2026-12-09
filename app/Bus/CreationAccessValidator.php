<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use Illuminate\Contracts\Container\Container;

/**
 * Asks the creation access a command's Authorize declaration names whether the caller passes past its profile's
 * grants; a declaration that names none never does.
 */
final readonly class CreationAccessValidator
{
    public function __construct(private Container $container) {}

    /**
     * @param  class-string<Command<mixed>>  $command
     */
    public function admitsPastProfile(string $command, Authorize $declaration): bool
    {
        if ($declaration->creationAccess === null) {
            return false;
        }

        return $this->container->make($declaration->creationAccess)->admitsPastProfile($command);
    }
}

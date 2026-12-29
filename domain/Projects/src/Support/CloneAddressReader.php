<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Git\RemoteSettingsReader;
use Domain\Projects\Dto\ProjectSource;

/**
 * Reads where a new project is cloned from.
 */
final readonly class CloneAddressReader
{
    public function __construct(private RemoteSettingsReader $remotes) {}

    /**
     * The address on the web of a remote on a connected server or written for SSH, and any other as it is written.
     */
    public function cloneAddressFor(string $remote, string $actorId): string
    {
        return $this->remotes->connectedAddressOf($remote, $actorId)->getOrElse(ProjectSource::webAddressOf($remote));
    }
}

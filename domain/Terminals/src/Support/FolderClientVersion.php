<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Terminals\Files\TerminalBundle;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Names the scripts a folder service copies to start agents of closed terminals, as the journal ships them.
 */
#[Scoped]
final readonly class FolderClientVersion
{
    /**
     * A service asks every few seconds, so every file is not read again each time.
     */
    private const int KEPT_SECONDS = 60;

    public function __construct(private TerminalBundle $bundle, private Repository $cache) {}

    /**
     * The digest a copy of the current scripts sends.
     */
    public function current(): string
    {
        return $this->cache->remember('terminals.folder_client_version', self::KEPT_SECONDS, $this->bundle->digest(...));
    }
}

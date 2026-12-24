<?php

declare(strict_types=1);

namespace App\Engine\SystemBridge\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * The system bridge was sent a request for a folder outside the folders it may show.
 */
final class FolderRefused extends DomainRefusal
{
    /**
     * Fails for a folder outside the shared folder.
     */
    public static function forPath(string $path): self
    {
        return new self(
            'folder.outside_shared',
            __('core.engine.system_bridge.folder_refused.for_path', ['path' => $path]),
            'folder',
        );
    }
}

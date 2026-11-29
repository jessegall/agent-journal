<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * The two reads of a smart-HTTP clone a private transfer may make: the reference discovery and the pack negotiation.
 */
enum GitOperation: string
{
    case Discovery = 'discovery';
    case UploadPack = 'upload-pack';

    /**
     * The path below the repository's address that the operation reads.
     */
    public function path(): string
    {
        return match ($this) {
            self::Discovery => '/info/refs?service=git-upload-pack',
            self::UploadPack => '/git-upload-pack',
        };
    }

    public function contentType(): string
    {
        return match ($this) {
            self::Discovery => 'application/x-git-upload-pack-advertisement',
            self::UploadPack => 'application/x-git-upload-pack-result',
        };
    }
}

<?php

declare(strict_types=1);

namespace Domain\Scripts\Drivers\ScriptTest;

use App\Deprecated\Access\Contracts\FileAccessPolicy;
use App\Deprecated\Support\Files\Enums\FileAccess;
use PhpOption\None;
use PhpOption\Option;

/**
 * Gives the adapter the recorded file response while no filesystem operation takes place.
 *
 * @deprecated
 */
final readonly class RecordedFilePolicy implements FileAccessPolicy
{
    public function refusalFor(string $sessionId, FileAccess $access, string $path): Option
    {
        return None::create();
    }
}

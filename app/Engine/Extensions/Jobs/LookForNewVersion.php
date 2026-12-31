<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\NewVersionLook;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Looks for a newer version of the extension a user pressed for.
 */
#[Tries(1)]
final class LookForNewVersion implements Job, ShouldQueue
{
    public string $connection = 'long';

    public function __construct(public readonly string $extensionId) {}

    public function handle(NewVersionLook $look): void
    {
        foreach (Extension::findById($this->extensionId) as $extension) {
            $look->look($extension, true);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Contracts\RecoverableMessage;
use App\Engine\Updates\Contracts\UpdateFolder;

/**
 * Writes the updater's request to stop one change of an extension.
 */
final readonly class RequestExtensionStop implements Job, RecoverableMessage
{
    public function __construct(public string $changeId) {}

    public function handle(UpdateFolder $folder): void
    {
        $folder->requestExtensionStop($this->changeId);
    }
}

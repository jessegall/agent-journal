<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;

/**
 * Writes the updater's request to take an extension away.
 */
final readonly class RequestExtensionRemoval implements Job
{
    public function __construct(
        public string $extensionId,
        public bool $deletesData,
        public string $changeId,
    ) {}

    public function handle(UpdateFolder $folder): void
    {
        $now = CarbonImmutable::now();

        $folder->requestExtensionRemoval($this->extensionId, $this->deletesData, $this->changeId, $now);
    }
}

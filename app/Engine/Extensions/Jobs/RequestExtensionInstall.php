<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;

/**
 * Writes the updater's request for an install.
 */
final readonly class RequestExtensionInstall implements Job
{
    public function __construct(
        public string $versionId,
        public string $changeId,
    ) {}

    public function handle(UpdateFolder $folder): void
    {
        $folder->requestExtensionInstall($this->versionId, $this->changeId, CarbonImmutable::now());
    }
}

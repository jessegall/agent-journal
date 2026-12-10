<?php

declare(strict_types=1);

namespace App\Projects\Commands\IssueProjectExportAttempt;

use App\Projects\ProjectCommand;
use App\Support\Data\RecordIdentity;

/**
 * The owner asks for a line to add a folder by its script: a request waits under the digest of the line's one-time
 * code, with the name of the folder the browser chose when it had a chooser, and replaces the owner's open requests.
 *
 * @extends ProjectCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class IssueProjectExportAttemptCommand extends ProjectCommand
{
    public function __construct(
        public string $codeDigest,
        public string|null $folderName = null,
    ) {}
}

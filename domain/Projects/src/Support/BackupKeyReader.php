<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;

/**
 * Reads the key that opens a project's backup from the sealed secrets.
 */
final readonly class BackupKeyReader
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * The key kept under the project; refused when the secrets cannot give it.
     *
     * @param  string  $reference
     * @param  string  $projectId
     * @return string
     *
     * @throws ProjectRefused
     */
    public function keyOf(string $reference, string $projectId): string
    {
        $owner = RecordReference::to(Project::class, $projectId)->toText();

        try {
            return $this->secrets->open($reference, $owner);
        } catch (SecretServiceUnreachable|SecretUnreadable $failure) {
            throw ProjectRefused::restoreKeyMissing($failure);
        }
    }
}

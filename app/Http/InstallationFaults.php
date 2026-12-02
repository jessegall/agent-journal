<?php

declare(strict_types=1);

namespace App\Http;

use App\Files\Contracts\Files;
use App\Files\Data\FilePath;
use App\Files\Exceptions\FileMissing;
use App\Files\Exceptions\FileUnreadable;
use App\Problems\Data\InstallationProblemSnapshot;
use App\Problems\Exceptions\InvalidInstallationSnapshot;
use Carbon\CarbonImmutable;
use Psr\Log\LoggerInterface;

/**
 * Reads the updater's last complete observation of the installation, storage/installation/faults.json, which
 * .docker/updater/repair.sh replaces whole after each pass; a file that is missing reads as unavailable, as on a
 * journal no updater watches, and one that cannot be trusted also logs its reason.
 */
final readonly class InstallationFaults
{
    public function __construct(private Files $files, private FilePath $faults, private LoggerInterface $log) {}

    public function read(CarbonImmutable $now): InstallationProblemSnapshot
    {
        try {
            $bytes = $this->files->readAtMost($this->faults, InstallationProblemSnapshot::BYTE_LIMIT + 1);

            return InstallationProblemSnapshot::decode($bytes, $now);
        } catch (FileMissing) {
            return InstallationProblemSnapshot::unavailable();
        } catch (FileUnreadable|InvalidInstallationSnapshot $failure) {
            $this->log->warning('The installation snapshot is unavailable.', [
                'reason' => $failure::class,
                'detail' => $failure->getMessage(),
            ]);

            return InstallationProblemSnapshot::unavailable();
        }
    }
}

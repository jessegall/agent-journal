<?php

declare(strict_types=1);

namespace App\Http;

use App\Installation\Dtos\InstallationProblemSnapshot;
use App\Installation\Exceptions\InvalidInstallationSnapshot;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Exceptions\FileMissing;
use App\Support\Files\Exceptions\FileUnreadable;
use Carbon\CarbonImmutable;
use Psr\Log\LoggerInterface;

/**
 * Reads the updater's last complete observation of the installation, storage/installation/faults.json, which
 * the supervisor replaces whole after each pass; a file that is missing reads as unavailable, as on a
 * journal no updater watches, and one that cannot be trusted also logs its reason.
 *
 * @deprecated
 */
final readonly class InstallationFaultReader
{
    public function __construct(private FileService $files, private FilePath $faults, private LoggerInterface $log) {}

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

<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Data\InstallationUpdateData;
use App\Deprecated\Http\Data\InstallationUpdateNoticeData;
use App\Deprecated\Http\Exceptions\InstallationUpdateInvalid;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * Reads the updater's last update for the update bar, storage/installation/update.json, which the updater replaces
 * whole at each step.
 *
 * @deprecated
 */
final readonly class InstallationUpdateReader
{
    public function __construct(
        private FileService $files,
        #[Config('journal.installation.update')]
        private string $update,
    ) {}

    /**
     * @return Option<InstallationUpdateData>
     *
     * @throws InstallationUpdateInvalid
     */
    public function last(): Option
    {
        return $this->files->readWhenPresent(FilePath::in(RootFolder::Project, $this->update))
            ->map(InstallationUpdateData::updateOf(...));
    }

    public function notice(): InstallationUpdateNoticeData
    {
        try {
            $last = $this->last();
        } catch (InstallationUpdateInvalid) {
            return InstallationUpdateNoticeData::from([
                'isAvailable' => false,
                'current' => Optional::create(),
                'isInvalid' => true,
            ]);
        }

        return InstallationUpdateNoticeData::from([
            'isAvailable' => $last->isDefined(),
            'current' => $last->getOrElse(Optional::create()),
        ]);
    }
}

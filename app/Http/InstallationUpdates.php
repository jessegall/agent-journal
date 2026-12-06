<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Data\InstallationUpdateData;
use App\Http\Data\InstallationUpdateNoticeData;
use App\Http\Exceptions\InstallationUpdateInvalid;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use JsonException;
use PhpOption\Option;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Spatie\LaravelData\Optional;
use TypeError;
use ValueError;

/**
 * Reads the updater's last update for the update bar, storage/installation/update.json, which the updater replaces
 * whole at each step.
 */
final readonly class InstallationUpdates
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
            ->map($this->updateOf(...));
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

    private function updateOf(string $text): InstallationUpdateData
    {
        try {
            $status = json_decode($text, true, flags: JSON_THROW_ON_ERROR);

            return InstallationUpdateData::from($status);
        } catch (JsonException|CannotCreateData|TypeError|ValueError $cause) {
            throw InstallationUpdateInvalid::because($cause);
        }
    }
}

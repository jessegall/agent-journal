<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Data\InstallationUpdateData;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use JsonException;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use ValueError;

/**
 * Reads the updater's last update for the update bar, storage/installation/update.json, which the updater replaces
 * whole at each step; none on a journal no updater installs, and none when the file cannot be read as an update.
 */
final readonly class InstallationUpdates
{
    public function __construct(
        private Files $files,
        #[Config('journal.installation.update')]
        private string $update,
    ) {}

    /**
     * @return Option<InstallationUpdateData>
     */
    public function last(): Option
    {
        return $this->files->readWhenPresent(FilePath::in(RootFolder::Project, $this->update))
            ->flatMap($this->updateOf(...));
    }

    /**
     * @return Option<InstallationUpdateData>
     */
    private function updateOf(string $text): Option
    {
        try {
            return Some::create(InstallationUpdateData::from(json_decode($text, true, flags: JSON_THROW_ON_ERROR)));
        } catch (JsonException|CannotCreateData|ValueError) {
            return None::create();
        }
    }
}

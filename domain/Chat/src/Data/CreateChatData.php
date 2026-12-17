<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Projects\Enums\FolderMode;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What a new chat is: its name, the model and effort its agent runs on, and the folder it works in on a project.
 */
final class CreateChatData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  FolderMode  $folderMode
     * @param  class-string<Driver>|Optional  $driver  the driver the agent runs on; the account's chat driver when left out
     */
    public function __construct(
        #[Max(120)]
        public readonly string $label,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly FolderMode $folderMode = FolderMode::ProjectFolder,
        public readonly string|Optional $driver = new Optional(),
    ) {}
}

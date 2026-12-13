<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Projects\Enums\FolderMode;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new chat is: its name, the model and effort its agent runs on, and the folder it works in on a project.
 */
final class CreateChatData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $label,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly FolderMode $folderMode = FolderMode::ProjectFolder,
    ) {}
}

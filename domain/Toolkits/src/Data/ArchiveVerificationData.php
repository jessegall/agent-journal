<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Resources\ToolkitArchiveResource;
use Domain\Toolkits\Support\WordJoiner;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The check of a release archive as its dialog shows it: what was requested, how far it is, and where it is saved.
 */
#[TypeScript]
final class ArchiveVerificationData extends JournalData
{
    /**
     * @param  ToolkitArchiveResource  $archive
     * @param  string  $line
     * @param  PageActionData  $save
     */
    public function __construct(
        public readonly ToolkitArchiveResource $archive,
        public readonly string $line,
        public readonly PageActionData $save,
    ) {}

    /**
     * The check of the archive.
     */
    public static function fromArchive(ToolkitArchive $archive): self
    {
        return self::from([
            'archive' => $archive->asResource(),
            'line' => self::lineOf($archive),
            'save' => PageActionData::ofCommand(
                __('toolkits.archive.save'),
                ImportToolkitArchiveCommand::class,
                $archive->id,
            ),
        ]);
    }

    /**
     * How far the check is, what it found, or why the archive is refused.
     */
    private static function lineOf(ToolkitArchive $archive): string
    {
        $commands = array_map(
            static fn (ArchiveFileData $program): string => $program->command,
            $archive->programList(),
        );

        return match ($archive->status) {
            ArchiveStatus::Checking => __('toolkits.archive.checking'),
            ArchiveStatus::Refused => $archive->problem->getOrElse(__('toolkits.archive.refused')),
            ArchiveStatus::Checked, ArchiveStatus::Saved => __('toolkits.archive.checked', [
                'commands' => WordJoiner::of($commands),
            ]),
        };
    }
}

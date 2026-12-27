<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the form of a new tool starts with: the install steps it can come from, the check it runs by default and where it
 * is saved.
 */
#[TypeScript]
final class ToolEditorData extends JournalData
{
    /**
     * The arguments a new tool's check runs its first command with.
     */
    public const string PROBE = '--version';

    /**
     * @param  list<InstallStepChoiceData>  $steps
     * @param  array<string, list<string>>  $stepPrograms  the programs of each install step, by the step's key
     * @param  string  $probe
     * @param  string  $saveHref
     * @param  string  $toolsHref  the Tools tab, where a tool made on its own shows
     * @param  PageActionData  $archive  opens the dialog that makes tools of an archive
     */
    public function __construct(
        #[DataCollectionOf(InstallStepChoiceData::class)]
        public readonly array $steps,
        public readonly array $stepPrograms,
        public readonly string $probe,
        public readonly string $saveHref,
        public readonly string $toolsHref,
        public readonly PageActionData $archive,
    ) {}

    /**
     * The address a new tool is saved at.
     */
    public static function saveAddress(): string
    {
        return ReaderActionAddress::withoutRecord(CreateToolkitEntryCommand::class, ReaderActionAddress::STAYING);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the form of a new tool starts with: the install steps it can come from, the names and commands that are taken,
 * the check it runs by default and where it is saved.
 */
#[TypeScript]
final class ToolEditorData extends JournalData
{
    /**
     * The name of the dialog that holds the form.
     */
    public const string NAME = 'toolkits.tool';

    /**
     * The arguments a new tool's check runs its first command with.
     */
    public const string CHECK = '--version';

    /**
     * @param  list<InstallStepChoiceData>  $steps
     * @param  array<string, list<string>>  $stepPrograms  the programs of each install step, by the step's key
     * @param  array<string, string>  $takenNames  the name of each tool there is, by its name in small letters
     * @param  array<string, string>  $commandOwners  each command a tool gives, with that tool's name
     * @param  list<string>  $baseCommands  the commands every image has
     * @param  string  $check
     * @param  string  $saveHref
     * @param  string  $toolsHref  the Tools tab, where a tool made on its own shows
     * @param  PageActionData  $archive  opens the dialog that makes tools of an archive
     */
    public function __construct(
        #[DataCollectionOf(InstallStepChoiceData::class)]
        public readonly array $steps,
        public readonly array $stepPrograms,
        public readonly array $takenNames,
        public readonly array $commandOwners,
        public readonly array $baseCommands,
        public readonly string $check,
        public readonly string $saveHref,
        public readonly string $toolsHref,
        public readonly PageActionData $archive,
    ) {}

    /**
     * The action that opens the form of a new tool.
     */
    public static function action(): PageActionData
    {
        return PageActionData::dialog(__('toolkits.actions.new_tool'), self::NAME);
    }

    /**
     * The dialog as a page of the toolkits declares it.
     */
    public static function dialog(): PageDialogData
    {
        return PageDialogData::onPage(ToolkitsIndexPage::class, 'components/dialog/ToolDialog', self::NAME, []);
    }

    /**
     * The address a new tool is saved at, with the notice that says it is made.
     */
    public static function saveAddress(): string
    {
        return ReaderActionAddress::withoutRecord(CreateToolkitEntryCommand::class, [
            'notice' => __('toolkits.tool_editor.created'),
        ]);
    }
}

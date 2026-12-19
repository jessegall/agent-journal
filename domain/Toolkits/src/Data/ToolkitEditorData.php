<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Models\ToolkitEntry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the dialog that makes, copies or edits a toolkit starts with: the name, what is in it already, and everything that
 * can go in.
 */
#[TypeScript]
final class ToolkitEditorData extends JournalData
{
    /**
     * The create.
     */
    public const string CREATE = 'create';

    /**
     * The copy.
     */
    public const string COPY = 'copy';

    /**
     * The edit.
     */
    public const string EDIT = 'edit';

    /**
     * The component.
     */
    private const string COMPONENT = 'components/dialog/ToolkitDialog';

    /**
     * @param  list<string>  $held  the pins that are in it already
     * @param  list<ToolkitPickData>  $picks
     * @param  string  $saveHref
     * @param  int  $version  the version an edit is made from; 0 for a new toolkit
     * @param  Option<string>  $name  none for a new toolkit
     * @param  Option<string>  $note  none when there is nothing to know first
     */
    public function __construct(
        public readonly array $held,
        #[DataCollectionOf(ToolkitPickData::class)]
        public readonly array $picks,
        public readonly string $saveHref,
        public readonly int $version,
        public readonly Option $name,
        public readonly Option $note,
    ) {}

    /**
     * The dialog of a new toolkit, blank until it is given what it starts with.
     *
     * @param  list<ToolkitPickData>  $picks
     * @return self
     */
    public static function blank(array $picks): self
    {
        return self::from([
            'picks' => $picks,
            'saveHref' => ReaderActionAddress::withoutRecord(CreateToolkitEntryCommand::class),
            'version' => 0,
        ]);
    }

    /**
     * The same dialog with a name, the pins that are in the toolkit already and what to know first.
     *
     * @param  string  $name
     * @param  list<string>  $held
     * @param  Option<string>  $note
     * @return self
     */
    public function startingWith(string $name, array $held, Option $note = new None()): self
    {
        return clone ($this, [
            'name' => new Some($name),
            'held' => $held,
            'note' => $note,
        ]);
    }

    /**
     * The same dialog, but its Save changes the toolkit in place of making a new one.
     */
    public function changing(ToolkitEntry $toolkit): self
    {
        $notice = ['notice' => __('toolkits.editor.saved')];
        $saveHref = ReaderActionAddress::of(UpdateToolkitEntryCommand::class, $toolkit->id, $notice);

        return clone ($this, [
            'saveHref' => $saveHref,
            'version' => $toolkit->version,
        ]);
    }

    /**
     * The action that opens the dialog in the mode.
     */
    public static function action(string $mode): PageActionData
    {
        $label = match ($mode) {
            self::COPY => __('toolkits.actions.copy'),
            self::EDIT => __('toolkits.actions.edit'),
            default => __('toolkits.actions.create'),
        };

        return PageActionData::dialog($label, DialogReferenceData::to(self::class)->for($mode));
    }

    /**
     * The dialogs a page of the toolkits declares, one per mode.
     *
     * @return list<PageDialogData>
     */
    public static function dialogs(): array
    {
        return array_map(self::dialogOf(...), [self::CREATE, self::COPY, self::EDIT]);
    }

    /**
     * The dialog in one mode.
     */
    private static function dialogOf(string $mode): PageDialogData
    {
        $dialog = DialogReferenceData::to(self::class)->for($mode);

        return PageDialogData::onPage(ToolkitsIndexPage::class, self::COMPONENT, $dialog, ['mode' => $mode]);
    }
}

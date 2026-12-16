<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog: its title, its question, one card for each way to connect a project, and Cancel.
 */
#[TypeScript]
final class AddProjectDialogData extends JournalData
{
    /**
     * The name of the dialog the New project action opens.
     */
    public const string DIALOG = 'projects.add';

    /**
     * The component.
     */
    private const string COMPONENT = 'components/project/AddProjectDialog';

    /**
     * @param  string  $title
     * @param  string  $line
     * @param  list<SetupOptionData>  $options
     * @param  string  $cancelLabel
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(SetupOptionData::class)]
        public readonly array $options,
        public readonly string $cancelLabel,
    ) {}

    /**
     * The action that opens the dialog.
     */
    public static function action(): PageActionData
    {
        return PageActionData::dialog(__('projects.actions.label'), self::DIALOG);
    }

    /**
     * The dialog as a page names it: what its action opens, and the component that draws it.
     */
    public static function pageDialog(): PageDialogData
    {
        return PageDialogData::onPage(self::class, self::COMPONENT, self::DIALOG, []);
    }

    /**
     * The dialog with a card for each way to connect a project.
     *
     * @param  list<SetupOptionData>  $options
     * @return AddProjectDialogData
     */
    public static function ofOptions(array $options): self
    {
        return self::from([
            'title' => __('projects.add_project_dialog.title'),
            'line' => __('projects.add_project_dialog.line'),
            'options' => $options,
            'cancelLabel' => __('projects.add_project_dialog.cancel_label'),
        ]);
    }
}

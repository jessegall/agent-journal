<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Extensions;

use App\Enums\Icon;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\WordsMenuActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Http\NoteFieldBuilder;
use Override;

/**
 * New note in the Spotlight, its form over the page that is open.
 */
final readonly class NewNoteSpotlight implements SpotlightSource
{
    public function __construct(private NoteFieldBuilder $fields) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $label = __('notes.actions.label');
        $dialog = DialogReferenceData::to(CreateNoteCommand::class);
        $action = PageActionData::dialog($label, $dialog)->withIcon(Icon::Add);

        $words = WordsMenuActionData::from([
            'page' => $action,
            'field' => 'title',
        ]);

        $form = CreationFormData::forCommand(
            CreateNoteCommand::class,
            $label,
            $this->fields->emptyFor(),
            __('core.frontend.words.save'),
        );

        return [
            SpotlightItemData::making(MenuItemData::action('new-note', $label, $words, Icon::Add))->withForm($form),
        ];
    }
}

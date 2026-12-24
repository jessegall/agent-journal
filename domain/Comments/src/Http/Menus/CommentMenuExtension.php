<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Menus;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Comments\Attributes\TakesComments;
use Domain\Comments\Http\CommentForm;
use Override;

/**
 * Adds Comment to the menu of a record that takes comments, among its leading actions.
 */
#[ExtendsMenu(RecordMenu::KEY)]
final readonly class CommentMenuExtension implements MenuExtension
{
    public function __construct(private RecordTypeRegistry $recordTypes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $comments = RecordReference::findInText($request->subject)->filter($this->isOffered(...))
            ->flatMap(TakesComments::on(?, $this->recordTypes));

        if ($comments->isEmpty()) {
            return $menu;
        }

        return $menu->withLeadingForm(__('comments.comment_form.label'), CommentForm::forRecord($request->subject));
    }

    /**
     * Whether others may open the record, as they may not open a draft.
     */
    private function isOffered(RecordReference $record): bool
    {
        return $this->recordTypes->findRecord($record)->isDefined();
    }
}

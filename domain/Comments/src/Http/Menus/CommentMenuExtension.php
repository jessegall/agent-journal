<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Comments\Attributes\TakesComments;
use Domain\Comments\Http\CommentForm;
use Override;

/**
 * Adds Comment to the menu of a record that takes comments, among its leading actions when its model says so.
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
            ->flatMap($this->commentsOf(...));

        if ($comments->isEmpty()) {
            return $menu;
        }

        $label = __('comments.comment_form.label');
        $form = CommentForm::forRecord($request->subject);

        if ($comments->get()->isLeading) {
            return $menu->withLeadingForm($label, $form);
        }

        return $menu->withForm($label, $form);
    }

    /**
     * Whether others may open the record, as they may not open a draft.
     */
    private function isOffered(RecordReference $record): bool
    {
        return $this->recordTypes->findRecord($record)->isDefined();
    }

    /**
     * What the record's model says about its comments; none for a model that takes none.
     *
     * @param  RecordReference  $record
     * @return Option<TakesComments>
     */
    private function commentsOf(RecordReference $record): Option
    {
        return $this->recordTypes->findClassOf($record->type)->flatMap(
            static fn (string $model): Option => Reflector::of($model)->findAttribute(TakesComments::class),
        );
    }
}

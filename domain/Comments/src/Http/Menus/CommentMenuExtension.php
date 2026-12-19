<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Menus;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Comments\Contracts\CommentTarget;
use Domain\Comments\Http\CommentForm;
use Override;

/**
 * Adds Comment to the menu of a record that takes comments, among its leading actions when its target says so.
 */
final readonly class CommentMenuExtension implements MenuExtension
{
    public function __construct(private RecordTypeRegistry $recordTypes, private DomainRegistry $domains) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $target = RecordReference::findInText($request->subject)->flatMap($this->targetOf(...));

        if ($target->isEmpty()) {
            return $menu;
        }

        $label = __('comments.comment_form.label');
        $form = CommentForm::forRecord($request->subject);

        if ($target->get()::isLeading()) {
            return $menu->withLeadingForm($label, $form);
        }

        return $menu->withForm($label, $form);
    }

    /**
     * The comment target of the record's type; none for a type that takes no comments.
     *
     * @param  RecordReference  $record
     * @return Option<CommentTarget>
     */
    private function targetOf(RecordReference $record): Option
    {
        $recordClass = $this->recordTypes->findClassOf($record->type);

        $target = array_find(
            $this->domains->extensionsOf(CommentTarget::class),
            static fn (CommentTarget $target): bool => $recordClass->select($target::recordClass())->isDefined(),
        );

        return Option::fromValue($target);
    }
}

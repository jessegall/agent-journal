<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\CommentTarget;
use App\Http\Pages\Contracts\LeadingCommentTarget;
use Domain\Comments\Http\CommentForm;
use Override;

/**
 * Adds Comment to the menu of a record that is a comment target, among its leading actions when it is a leading one.
 */
final readonly class CommentMenuExtension implements MenuExtension
{
    public function __construct(private RecordTypeRegistry $recordTypes) {}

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
        $subject = RecordReference::findInText($request->subject);
        $isTarget = $subject->filter($this->isTarget(...))->isDefined();

        if (! $isTarget) {
            return $menu;
        }

        $label = __('comments.comment_form.label');
        $form = CommentForm::forRecord($request->subject);

        if ($subject->filter($this->isLeading(...))->isDefined()) {
            return $menu->withLeadingForm($label, $form);
        }

        return $menu->withForm($label, $form);
    }

    /**
     * Whether the record's type is a comment target.
     */
    private function isTarget(RecordReference $record): bool
    {
        return $this->recordTypes->findClassOf($record->type)->filter(self::isTargetClass(...))->isDefined();
    }

    /**
     * Whether the record's type shows Comment as a button.
     */
    private function isLeading(RecordReference $record): bool
    {
        return $this->recordTypes->findClassOf($record->type)->filter(self::isLeadingClass(...))->isDefined();
    }

    /**
     * Whether the class is a comment target that shows Comment as a button.
     */
    private static function isLeadingClass(string $class): bool
    {
        return Reflector::matchesType($class, LeadingCommentTarget::class);
    }

    /**
     * Whether the class is a comment target.
     */
    private static function isTargetClass(string $class): bool
    {
        return Reflector::matchesType($class, CommentTarget::class);
    }
}

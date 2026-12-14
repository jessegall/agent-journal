<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Menus;

use App\Engine\Records\RecordReference;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Comments\Attributes\CommentableRecord;
use Domain\Comments\Http\CommentForm;
use Override;

/**
 * Adds Comment to the menu of every record that takes comments.
 */
final readonly class CommentMenuExtension implements MenuExtension
{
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
        $takesComments = $subject->filter(CommentableRecord::allows(...))->isDefined();

        if (! $takesComments) {
            return $menu;
        }

        return $menu->withForm(__('comments.comment_form.label'), CommentForm::forRecord($request->subject));
    }
}

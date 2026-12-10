<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Exceptions;

use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * Setup cannot make the first account: the journal has one already, so the user signs in instead.
 *
 * @deprecated
 */
final class FirstAccountRefused extends RuntimeException
{
    /**
     * The note the sign-in page shows a user who opened setup once an account exists.
     */
    public const string SIGN_IN_NOTE = 'This journal already has an account. Sign in to continue.';

    /**
     * The flash key the sign-in page reads the note from.
     */
    public const string NOTE_FLASH_KEY = 'signInNote';

    public static function accountExists(): self
    {
        return new self('This journal already has an account, so setup makes no other.');
    }

    /**
     * Setup answers with the sign-in page and its note.
     */
    public function render(PageActionResponder $responses): RedirectResponse
    {
        return $responses->onToWith(route('login'), self::NOTE_FLASH_KEY, self::SIGN_IN_NOTE);
    }
}

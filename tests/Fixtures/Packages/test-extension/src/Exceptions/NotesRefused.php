<?php

declare(strict_types=1);

namespace Domain\TestExtension\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when something with the notes is refused.
 */
final class NotesRefused extends DomainRefusal
{
    /**
     * An agent runs on an account of a user, and this user has none.
     */
    public static function withoutAccount(): self
    {
        return new self('test_note.without_account', __('test_extension.refused.without_account'));
    }

    /**
     * The plan to read the notes with is gone, or has no phase.
     */
    public static function withoutPlan(): self
    {
        return new self('notes.without_plan', __('test_extension.refused.without_plan'));
    }
}

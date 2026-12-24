<?php

declare(strict_types=1);

namespace Domain\Notes\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a note is refused.
 */
final class NoteRefused extends DomainRefusal
{
    /**
     * The refusal for a project that does not exist.
     */
    public static function projectGone(): self
    {
        return new self(
            'note.project_gone',
            __('notes.refused.project_gone'),
            nextStep: __('notes.prompts.refused.name_project'),
        );
    }

    /**
     * The refusal for a note without a project, by somebody who works in none.
     */
    public static function withoutProject(): self
    {
        return new self(
            'note.without_project',
            __('notes.refused.without_project'),
            nextStep: __('notes.prompts.refused.name_project'),
        );
    }

    /**
     * The refusal for deleting a project with notes while no user chose where they go.
     */
    public static function projectInUse(int $count): self
    {
        return new self('note.project_in_use', trans_choice('notes.refused.project_in_use', $count));
    }
}

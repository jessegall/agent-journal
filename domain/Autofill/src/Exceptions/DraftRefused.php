<?php

declare(strict_types=1);

namespace Domain\Autofill\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * An answer to a draft that is refused: it waits elsewhere, has its answer already, or has no such field.
 */
final class DraftRefused extends DomainRefusal
{
    /**
     * Refuses a draft that does not wait in the chat the agent works in.
     */
    public static function notWaitingHere(): self
    {
        return new self('draft.not_waiting_here', __('autofill.draft_refused.not_waiting_here'));
    }

    /**
     * Refuses to fill a draft that has its answer already.
     */
    public static function settled(): self
    {
        return new self('draft.settled', __('autofill.draft_refused.settled'));
    }

    /**
     * Refuses values for fields the form does not have.
     *
     * @param  list<string>  $names
     * @param  list<string>  $fields
     * @return self
     */
    public static function unknownFields(array $names, array $fields): self
    {
        $unknown = implode(', ', $names);
        $known = implode(', ', $fields);

        return new self('draft.unknown_fields', __('autofill.draft_refused.unknown_fields', [
            'unknown' => $unknown,
            'known' => $known,
        ]), 'values');
    }
}

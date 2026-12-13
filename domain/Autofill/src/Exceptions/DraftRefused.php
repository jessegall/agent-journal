<?php

declare(strict_types=1);

namespace Domain\Autofill\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A draft that cannot be made: a sentence with nothing to draft from.
 */
final class DraftRefused extends DomainRefusal
{
    /**
     * Refuses a draft that does not wait in the chat the agent works in.
     */
    public static function notWaitingHere(): self
    {
        return new self('draft.not_waiting_here', 'No form with this id waits for you in this chat.');
    }

    /**
     * Refuses to fill a draft that has its answer already.
     */
    public static function settled(): self
    {
        return new self('draft.settled', 'This form was filled or refused already.');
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

        return new self('draft.unknown_fields', "The form has no field {$unknown}. Its fields are: {$known}.", 'values');
    }
}

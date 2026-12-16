<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Why a chat mark cannot be written or deleted.
 */
final class ChatMarkRefused extends DomainRefusal
{
    /**
     * The refusal for a mark in a chat the writer is no member of.
     */
    public static function notMember(): self
    {
        return new self('chat_mark.not_member', __('chat.chat_mark_refused.not_member'));
    }

    /**
     * The refusal for an agent marking another chat than the one it works in.
     */
    public static function wrongChat(): self
    {
        return new self('chat_mark.other_chat', __('chat.chat_mark_refused.other_chat'));
    }

    /**
     * The refusal for a mark only the journal itself writes.
     */
    public static function systemType(): self
    {
        return new self('chat_mark.system_type', __('chat.chat_mark_refused.system_type'));
    }

    /**
     * The refusal for deleting a mark of the journal or of somebody else.
     */
    public static function notWrittenByCaller(): self
    {
        return new self('chat_mark.not_own', __('chat.chat_mark_refused.not_own'));
    }

    /**
     * The refusal for a mark of a run that is unknown, or that somebody asked to stop.
     */
    public static function runEnded(): self
    {
        return new self('chat_mark.run_ended', __('chat.chat_mark_refused.run_ended'));
    }

    /**
     * The refusal for a mark of an occurrence another source wrote first.
     */
    public static function occurrenceTaken(): self
    {
        return new self('chat_mark.occurrence_taken', __('chat.chat_mark_refused.occurrence_taken'));
    }

    /**
     * The refusal for a mark whose source does not match the action it names.
     */
    public static function unknownSource(): self
    {
        return new self('chat_mark.unknown_source', __('chat.chat_mark_refused.unknown_source'));
    }
}

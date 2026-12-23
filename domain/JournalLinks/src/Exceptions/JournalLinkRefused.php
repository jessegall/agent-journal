<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\JournalLinks\Enums\InviteRefusal;

/**
 * Thrown when an invite or a link to another journal cannot do what is asked.
 */
final class JournalLinkRefused extends DomainRefusal
{
    /**
     * The code of the refusal of another link while the journal has as many as are allowed.
     */
    public const string TOO_MANY_LINKS = 'journal_link.too_many';

    /**
     * An invite that opens nothing any more.
     */
    public static function inviteClosed(InviteRefusal $why): self
    {
        return new self("journal_invite.{$why->value}", __("journal-links.invite_refused.{$why->value}"));
    }

    /**
     * Another invite of an actor who has as many as are allowed.
     */
    public static function tooManyInvites(int $limit): self
    {
        return new self('journal_invite.too_many', __('journal-links.invite_refused.too_many', ['limit' => $limit]));
    }

    /**
     * An invite of a journal that no other one can reach.
     */
    public static function noPublicAddress(): self
    {
        return new self('journal_invite.no_address', __('journal-links.invite_refused.no_address'));
    }

    /**
     * Another link of a journal that has as many as are allowed.
     */
    public static function tooManyLinks(int $limit): self
    {
        return new self(self::TOO_MANY_LINKS, __('journal-links.link_refused.too_many', ['limit' => $limit]));
    }

    /**
     * A step a link does not take from the state it is in.
     */
    public static function impossibleStep(): self
    {
        return new self('journal_link.ended', __('journal-links.link_refused.ended'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\JournalLinks\Enums\InviteRefusal;
use Domain\JournalLinks\Enums\JoinRefusal;

/**
 * Thrown when an invite or a link to another journal cannot do what was requested.
 */
final class JournalLinkRefused extends DomainRefusal
{
    /**
     * The code of the refusal of another link while the journal has as many as are allowed.
     */
    public const string TOO_MANY_LINKS = 'journal_link.too_many';

    /**
     * The field the link of an invite is pasted in.
     */
    private const string LINK = 'link';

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
     * A change of the address that was confirmed before the choice, the address or what it affects changed.
     */
    public static function changedSinceAsked(): self
    {
        return new self('journal_tunnel.changed', __('journal-links.tunnels.changed'));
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

    /**
     * A text that is not the link of an invite.
     */
    public static function noInviteLink(): self
    {
        return new self('journal_link.no_invite', __('journal-links.join_refused.no_invite'), self::LINK);
    }

    /**
     * An invite this journal did not get in with.
     */
    public static function notJoined(JoinRefusal $why): self
    {
        return new self("journal_link.{$why->value}", __("journal-links.join_refused.{$why->value}"), self::LINK);
    }

    /**
     * An inbox that is no chat with another journal, or that of somebody else.
     */
    public static function noSharedChat(): self
    {
        return new self('journal_link.none', __('journal-links.mcp.leave.none'));
    }

    /**
     * An agent that works for nobody, so there is nobody here the chat would be for.
     */
    public static function withoutOwner(): self
    {
        return new self('journal_link.nobody', __('journal-links.join_refused.nobody'));
    }
}

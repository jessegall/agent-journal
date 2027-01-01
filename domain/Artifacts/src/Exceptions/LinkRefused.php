<?php

declare(strict_types=1);

namespace Domain\Artifacts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change of a link is refused. It says only what the person can do next.
 */
final class LinkRefused extends DomainRefusal
{
    /**
     * The refusal for anyone but the person signed in.
     */
    public static function personOnly(): self
    {
        return new self('artifact_link.person_only', __('artifacts.link.refused.person_only'));
    }

    /**
     * The refusal for anyone but an owner who turns links on.
     */
    public static function ownerOnly(): self
    {
        return new self('artifact_link.owner_only', __('artifacts.link.refused.owner_only'));
    }

    /**
     * The refusal to send to an agent the person may not write to.
     */
    public static function agentClosed(string $name): self
    {
        return new self('artifact_link.agent_closed', __('artifacts.link.refused.agent_closed', ['name' => $name]));
    }

    /**
     * The refusal to delete the comments of somebody else's artifact at once.
     */
    public static function commentsKept(): self
    {
        return new self('artifact_link.comments_kept', __('artifacts.link.refused.comments_kept'));
    }

    /**
     * The refusal while there is no public address to share at.
     */
    public static function noAddress(): self
    {
        return new self('artifact_link.no_address', __('artifacts.link.refused.no_address'));
    }

    /**
     * The refusal for a review that can no longer be approved, for whatever reason.
     */
    public static function reviewAgain(): self
    {
        return new self('artifact_link.review_again', __('artifacts.link.refused.review_again'));
    }

    /**
     * The refusal while another review of the artifact is open.
     */
    public static function reviewOpen(): self
    {
        return new self('artifact_link.review_open', __('artifacts.link.refused.review_open'));
    }

    /**
     * The refusal while the frozen copies of the journal leave no room for another.
     */
    public static function noRoom(): self
    {
        return new self('artifact_link.no_room', __('artifacts.link.refused.no_room'));
    }

    /**
     * The refusal while the journal has as many links as it keeps.
     */
    public static function tooMany(): self
    {
        return new self('artifact_link.too_many', __('artifacts.link.refused.too_many'));
    }

    /**
     * The refusal for a link somebody changed meanwhile.
     */
    public static function changed(): self
    {
        return new self('artifact_link.changed', __('artifacts.link.refused.changed'));
    }
}

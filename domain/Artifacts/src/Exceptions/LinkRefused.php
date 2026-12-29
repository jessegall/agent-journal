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
     * The refusal for a link somebody changed meanwhile.
     */
    public static function changed(): self
    {
        return new self('artifact_link.changed', __('artifacts.link.refused.changed'));
    }
}

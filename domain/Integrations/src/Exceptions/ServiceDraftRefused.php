<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a service that is being added or replaced cannot go on to its next step.
 */
final class ServiceDraftRefused extends DomainRefusal
{
    /**
     * No source to read the service from, or more than one.
     */
    public static function oneSource(): self
    {
        return new self('service_draft.source', __('integrations.service_draft_refused.source'), 'spec');
    }

    /**
     * A sign-in that is not filled in whole, or that holds a character no request can carry.
     */
    public static function signInIncomplete(): self
    {
        return new self('service_draft.sign_in_values', __('integrations.service_draft_refused.sign_in_values'), 'values');
    }

    /**
     * A service that needs a sign-in it did not get.
     */
    public static function signInMissing(): self
    {
        return new self('service_draft.sign_in', __('integrations.service_draft_refused.sign_in'));
    }

    /**
     * A service without one action that is chosen and can be done.
     */
    public static function withoutActions(): self
    {
        return new self('service_draft.actions', __('integrations.service_draft_refused.actions'), 'chosen');
    }

    /**
     * A draft that ran out or belongs to someone else.
     */
    public static function expired(): self
    {
        return new self('service_draft.expired', __('integrations.service_draft_refused.expired'));
    }
}

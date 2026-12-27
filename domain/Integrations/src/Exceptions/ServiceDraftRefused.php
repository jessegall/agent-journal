<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Throwable;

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
     * An address at which no Sentry answers.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function noSentry(Option|Throwable $cause = new None()): self
    {
        $message = __('integrations.service_draft_refused.no_sentry');

        return new self('service_draft.no_sentry', $message, 'spec', previous: $cause);
    }

    /**
     * An address the journal does not open, such as one on a network at home.
     */
    public static function notPublic(PublicAddressRefused $cause): self
    {
        $message = __('integrations.service_draft_refused.not_public');

        return new self('service_draft.not_public', $message, 'spec', previous: $cause);
    }

    /**
     * A sign-in that is not filled in whole, or that holds a character no request can carry.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function signInIncomplete(Option|Throwable $cause = new None()): self
    {
        $message = __('integrations.service_draft_refused.sign_in_values');

        return new self('service_draft.sign_in_values', $message, 'values', previous: $cause);
    }

    /**
     * A service that needs a sign-in it did not get.
     */
    public static function signInMissing(): self
    {
        return new self('service_draft.sign_in', __('integrations.service_draft_refused.sign_in'));
    }

    /**
     * A sign-in the service turned down when it was tried.
     */
    public static function signInRefused(string $host, Throwable $cause): self
    {
        $message = __('integrations.service_draft_refused.sign_in_refused', ['host' => $host]);

        return new self('service_draft.sign_in_refused', $message, 'values', previous: $cause);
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

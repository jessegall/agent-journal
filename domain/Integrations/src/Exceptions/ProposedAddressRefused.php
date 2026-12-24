<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Throwable;

/**
 * Thrown when the address an agent gave does not lead to a service that can be reviewed.
 */
final class ProposedAddressRefused extends DomainRefusal
{
    /**
     * The form field of the address.
     */
    private const string ADDRESS = 'address';

    /**
     * An address nothing answers at that can be read.
     */
    public static function notReached(Throwable $cause): self
    {
        return new self(
            'proposed_address.not_reached',
            __('integrations.proposal_reading.not_reached'),
            self::ADDRESS,
            $cause,
        );
    }

    /**
     * An address with something else than a service, or with one that can do nothing the journal can.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function withoutActions(Option|Throwable $cause = new None()): self
    {
        return new self(
            'proposed_address.no_actions',
            __('integrations.proposal_reading.no_actions'),
            self::ADDRESS,
            $cause,
        );
    }

    /**
     * A service that is there and cannot be used as it is, with what is wrong with it.
     */
    public static function unusable(DomainRefusal $cause): self
    {
        return new self('proposed_address.unusable', $cause->getMessage(), self::ADDRESS, $cause);
    }
}

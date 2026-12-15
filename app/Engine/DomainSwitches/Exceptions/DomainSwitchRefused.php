<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A domain switch refused, with the refusal code a caller answers by.
 */
final class DomainSwitchRefused extends DomainRefusal
{
    /**
     * Refuses switching off a domain the journal cannot run without.
     */
    public static function coreDomain(string $label): self
    {
        $message = __('core.engine.domain_switches.refused.core_domain', ['label' => $label]);

        return new self('domain_switch.core_domain', $message);
    }

    /**
     * Refuses a key no listed domain has.
     */
    public static function unknown(string $key): self
    {
        $message = __('core.engine.domain_switches.refused.unknown', ['key' => $key]);

        return new self('domain_switch.unknown', $message);
    }
}

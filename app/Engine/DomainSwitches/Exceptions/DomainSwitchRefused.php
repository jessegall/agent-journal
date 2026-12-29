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
     * Refuses switching off a domain while it, or a domain that goes off with it, still runs work.
     *
     * @param  string  $label
     * @param  list<string>  $runningWork
     * @return self
     */
    public static function busy(string $label, array $runningWork): self
    {
        $work = implode(', ', $runningWork);

        $message = __('core.engine.domain_switches.refused.busy', [
            'label' => $label,
            'work' => $work,
        ]);

        return new self('domain_switch.busy', $message);
    }

    /**
     * Refuses switching one domain of an extension of several, which only switches as a whole.
     */
    public static function partOfExtension(string $label): self
    {
        $message = __('core.engine.domain_switches.refused.part_of_extension', ['label' => $label]);

        return new self('domain_switch.part_of_extension', $message);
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

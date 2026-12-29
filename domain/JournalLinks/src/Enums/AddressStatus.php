<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddress;

/**
 * Whether other journals reach this one at its public address.
 */
enum AddressStatus: string
{
    use ComparesSelf;

    case On = 'on';

    /**
     * There is none, or its tunnel is turned off.
     */
    case Off = 'off';

    case Starting = 'starting';

    /**
     * The tunnel does not open, and its program tries again.
     */
    case Failed = 'failed';

    /**
     * The service no longer takes the sign-in.
     */
    case NeedsUser = 'needs-user';

    /**
     * The state of the public address: the journal's own domain, or else what the tunnel it uses means.
     *
     * @param  PublicAddress  $own
     * @param  Option<JournalTunnel>  $tunnel
     * @return self
     */
    public static function of(PublicAddress $own, Option $tunnel = new None()): self
    {
        if ($own->isPublic()) {
            return self::On;
        }

        return $tunnel->map(self::ofTunnel(...))->getOrElse(self::Off);
    }

    /**
     * What the tunnel means for the address.
     */
    private static function ofTunnel(JournalTunnel $tunnel): self
    {
        if (! $tunnel->is_turned_on || ! $tunnel->isSignedIn()) {
            return self::Off;
        }

        return match ($tunnel->state) {
            TunnelStatus::Starting => self::Starting,
            TunnelStatus::Open => self::On,
            TunnelStatus::Refused => self::NeedsUser,
            TunnelStatus::Stopped => self::Failed,
        };
    }

    /**
     * What the user reads.
     */
    public function label(): string
    {
        return __("journal-links.tunnels.states.{$this->value}");
    }

    /**
     * The colour it is shown in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::On => StateTone::Good,
            self::Off => StateTone::Waiting,
            self::Starting => StateTone::Busy,
            self::Failed => StateTone::Danger,
            self::NeedsUser => StateTone::Warn,
        };
    }
}

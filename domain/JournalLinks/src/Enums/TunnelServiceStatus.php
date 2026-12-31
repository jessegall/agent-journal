<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * How a service that can lead an address here stands among the integrations.
 */
enum TunnelServiceStatus: string
{
    use ComparesSelf;

    case Off = 'off';

    /**
     * Nobody signed in to it.
     */
    case SignedOut = 'signed-out';

    /**
     * Somebody signed in, and the journal does not go through it.
     */
    case SignedIn = 'signed-in';

    /**
     * The journal goes through it, and its tunnel is turned off.
     */
    case TurnedOff = 'turned-off';

    /**
     * It no longer takes the sign-in.
     */
    case NeedsUser = 'needs-user';

    case Starting = 'starting';

    case InUse = 'in-use';

    /**
     * Its tunnel is open, and the public address does not show the page of shared records.
     */
    case PagesUnreachable = 'pages-unreachable';

    /**
     * Its tunnel is open, and what shows a shared record does not answer there.
     */
    case ViewerUnreachable = 'viewer-unreachable';

    /**
     * The journal goes through it, and its tunnel does not open.
     */
    case Failed = 'failed';

    /**
     * What the tunnel of the service says of it.
     *
     * @param  Option<JournalTunnel>  $tunnel  none for a service nobody used yet
     * @return self
     */
    public static function of(Option $tunnel = new None()): self
    {
        return $tunnel->map(self::ofTunnel(...))->getOrElse(self::SignedOut);
    }

    /**
     * What the tunnel says of its service.
     */
    private static function ofTunnel(JournalTunnel $tunnel): self
    {
        return match (true) {
            ! $tunnel->is_service_on => self::Off,
            ! $tunnel->isSignedIn() => self::SignedOut,
            ! $tunnel->is_chosen => self::SignedIn,
            ! $tunnel->is_turned_on => self::TurnedOff,
            default => match ($tunnel->state) {
                TunnelStatus::Starting => self::Starting,
                TunnelStatus::Open => self::ofOpen($tunnel),
                TunnelStatus::Refused => self::NeedsUser,
                TunnelStatus::Stopped => self::Failed,
            },
        };
    }

    /**
     * What an open tunnel says: it counts as in use only once its address was opened.
     */
    private static function ofOpen(JournalTunnel $tunnel): self
    {
        return $tunnel->reach->map(static fn (TunnelReach $reach): self => match ($reach) {
            TunnelReach::PageUnreachable => self::PagesUnreachable,
            TunnelReach::ViewerUnreachable => self::ViewerUnreachable,
            TunnelReach::Reached, TunnelReach::Unverified => self::InUse,
        })->getOrElse(self::Starting);
    }

    /**
     * What the user reads.
     */
    public function label(): string
    {
        return __("journal-links.service.states.{$this->value}");
    }

    /**
     * The colour it is shown in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Off, self::SignedOut, self::TurnedOff => StateTone::Waiting,
            self::SignedIn, self::InUse => StateTone::Good,
            self::Starting => StateTone::Busy,
            self::Failed, self::PagesUnreachable, self::ViewerUnreachable => StateTone::Danger,
            self::NeedsUser => StateTone::Warn,
        };
    }
}

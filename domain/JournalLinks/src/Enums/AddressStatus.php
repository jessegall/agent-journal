<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether other journals reach this one at its address, as the settings show it.
 */
#[TypeScript]
enum AddressStatus: string
{
    use ComparesSelf;

    /**
     * An address of its own on the internet.
     */
    case Public = 'public';

    case NotPublic = 'not-public';

    /**
     * A tunnel is chosen, and the server it runs through is missing.
     */
    case ServerNeeded = 'server-needed';

    /**
     * A tunnel is chosen, and its key is missing.
     */
    case KeyNeeded = 'key-needed';

    case Starting = 'starting';
    case Open = 'open';
    case Refused = 'refused';
    case Stopped = 'stopped';

    /**
     * Whether the journal's own address is one of the internet.
     */
    public static function ofPublicAddress(PublicAddress $address): self
    {
        if ($address->isPublic()) {
            return self::Public;
        }

        return self::NotPublic;
    }

    /**
     * What the tunnel means for the address.
     */
    public static function ofTunnel(JournalTunnel $tunnel): self
    {
        if ($tunnel->isWithoutServer()) {
            return self::ServerNeeded;
        }

        if ($tunnel->isWithoutKey()) {
            return self::KeyNeeded;
        }

        return match ($tunnel->state) {
            TunnelStatus::Starting => self::Starting,
            TunnelStatus::Open => self::Open,
            TunnelStatus::Refused => self::Refused,
            TunnelStatus::Stopped => self::Stopped,
        };
    }

    /**
     * Whether the address of the tunnel is the one to show: it leads here, or did until it broke off.
     */
    public function hasAddress(): bool
    {
        return $this->isOneOf(self::Open, self::Stopped);
    }
}

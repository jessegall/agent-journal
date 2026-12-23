<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Profiles\Attributes\PublicAddress;
use Spatie\LaravelData\Attributes\Validation\Between;

/**
 * An address on the internet with the port agents of the profile may reach there, besides the web.
 */
final class ProfileAddressData extends JournalData
{
    /**
     * @param  string  $address  an IPv4 address, a range such as 203.0.113.0/24, or a host name
     * @param  int  $port
     */
    public function __construct(
        #[Trimmed]
        #[PublicAddress]
        public readonly string $address,
        #[Between(1, 65535)]
        public readonly int $port,
    ) {}

    /**
     * The address and its port as one text, such as 203.0.113.7:22.
     */
    public function label(): string
    {
        return "{$this->address}:{$this->port}";
    }
}

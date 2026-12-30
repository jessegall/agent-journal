<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Profiles\Attributes\PublicAddress;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An address on the internet with the port agents of the profile may reach there, besides the web.
 */
#[TypeScript]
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

    /**
     * The addresses with their ports as texts.
     *
     * @param  list<self>  $addresses
     * @return list<string>
     */
    public static function labelsOf(array $addresses): array
    {
        return array_map(static fn (self $address): string => $address->label(), $addresses);
    }

    /**
     * Each of the addresses once, without the others.
     *
     * @param  list<self>  $addresses
     * @param  list<self>  $others
     * @return list<self>
     */
    public static function without(array $addresses, array $others): array
    {
        $left = array_diff_key(self::byLabel($addresses), self::byLabel($others));

        return array_values($left);
    }

    /**
     * The addresses by their text.
     *
     * @param  list<self>  $addresses
     * @return array<string, self>
     */
    private static function byLabel(array $addresses): array
    {
        return array_combine(self::labelsOf($addresses), $addresses);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Profiles\Attributes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Checks that a text names an IPv4 address, a range of them or a full host name on the internet, and refuses a private
 * address, also as a part of a range. What a host name leads to is checked where it is opened.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class PublicAddress extends CustomValidationAttribute implements ValidationRule
{
    /**
     * The ranges that are not on the internet.
     */
    private const array CLOSED_RANGES = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '168.63.129.16/32',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '224.0.0.0/3',
    ];

    /**
     * An address with the length of its range, if it has one.
     */
    private const string ADDRESS = '/^(\d{1,3}(?:\.\d{1,3}){3})(?:\/(\d{1,2}))?$/D';

    /**
     * A host name with a dot, whose last part starts with a letter, so no number passes for a name.
     */
    private const string HOST_NAME = '/^(?=.{1,253}$)(?:[a-z0-9][a-z0-9-]{0,62}\.)+[a-z][a-z0-9-]{0,62}$/iD';

    /**
     * The endings of names that only lead somewhere inside a network.
     */
    private const string INNER_NAME = '/\.(?:internal|local|localhost|svc)$/iD';

    /**
     * The attribute itself, which is the rule.
     */
    #[Override]
    public function getRules(ValidationPath $path): ValidationRule
    {
        return $this;
    }

    /**
     * Fails a text that names no address, and an address that is not on the internet. The type refuses what is no text.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        foreach (self::refusalOf(trim($value)) as $refusal) {
            $fail($refusal);
        }
    }

    /**
     * Why the address is refused; none for one on the internet.
     *
     * @param  string  $address
     * @return Option<string>
     */
    private static function refusalOf(string $address): Option
    {
        if (! self::isAddress($address) && preg_match(self::HOST_NAME, $address) !== 1) {
            return new Some(__('profiles.attributes.public_address.unknown', ['address' => $address]));
        }

        if (self::isClosed($address)) {
            return new Some(__('profiles.attributes.public_address.closed', ['address' => $address]));
        }

        return new None();
    }

    /**
     * Whether the text is an IPv4 address or a range of them.
     */
    private static function isAddress(string $address): bool
    {
        if (preg_match(self::ADDRESS, $address, $match) !== 1) {
            return false;
        }

        if (filter_var($match[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        return ! isset($match[2]) || (int) $match[2] <= 32;
    }

    /**
     * Whether the address, a part of the range or the ending of the name leads inside a network.
     */
    private static function isClosed(string $address): bool
    {
        if (self::isAddress($address)) {
            return self::overlapsClosedRange($address);
        }

        return preg_match(self::INNER_NAME, $address) === 1;
    }

    /**
     * Whether the range overlaps a closed one: of two ranges that overlap, one holds the start of the other.
     */
    private static function overlapsClosedRange(string $address): bool
    {
        return IpUtils::checkIp(Str::before($address, '/'), self::CLOSED_RANGES) || self::holdsClosedRange($address);
    }

    /**
     * Whether a closed range starts inside the range.
     */
    private static function holdsClosedRange(string $address): bool
    {
        return array_any(
            self::CLOSED_RANGES,
            static fn (string $closed): bool => IpUtils::checkIp4(Str::before($closed, '/'), $address),
        );
    }
}

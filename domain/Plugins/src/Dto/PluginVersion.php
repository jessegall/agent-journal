<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A release version with semantic version precedence.
 */
final readonly class PluginVersion
{
    /**
     * @param  list<string>  $numbers
     * @param  list<string>  $preRelease
     */
    private function __construct(private array $numbers, private array $preRelease) {}

    /**
     * The version in a tag or manifest, if it has semantic version syntax.
     *
     * @param  string  $value
     * @return Option<self>
     */
    public static function read(string $value): Option
    {
        $pattern = '/^v?(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)'
            .'(?:-([0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*))?(?:\+[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?$/D';

        if (preg_match($pattern, $value, $parts) !== 1) {
            return new None();
        }

        $preRelease = Option::given($parts[4] ?? null)
            ->map(static fn (string $written): array => explode('.', $written))
            ->getOrElse([]);

        foreach ($preRelease as $part) {
            if (ctype_digit($part) && strlen($part) > 1 && $part[0] === '0') {
                return new None();
            }
        }

        return new Some(new self([$parts[1], $parts[2], $parts[3]], $preRelease));
    }

    /**
     * The precedence of two versions as they were written; one that is no semantic version comes before all that are.
     */
    public static function compareTexts(string $left, string $right): int
    {
        $leftVersion = self::read($left);
        $rightVersion = self::read($right);

        if ($leftVersion->isDefined() && $rightVersion->isDefined()) {
            return $leftVersion->get()->compare($rightVersion->get());
        }

        return ($leftVersion->isDefined() <=> $rightVersion->isDefined()) ?: version_compare($left, $right);
    }

    /**
     * Whether this version is a pre-release.
     */
    public function isPreRelease(): bool
    {
        return $this->preRelease !== [];
    }

    /**
     * The precedence of this version relative to the other.
     */
    public function compare(self $other): int
    {
        $order = self::compareParts($this->numbers, $other->numbers);

        if ($order !== 0 || ! $this->isPreRelease() || ! $other->isPreRelease()) {
            return $order ?: $other->isPreRelease() <=> $this->isPreRelease();
        }

        return self::compareParts($this->preRelease, $other->preRelease);
    }

    /**
     * The precedence of two lists of version identifiers.
     *
     * @param  list<string>  $left
     * @param  list<string>  $right
     * @return int
     */
    private static function compareParts(array $left, array $right): int
    {
        foreach ($left as $index => $part) {
            if (! isset($right[$index])) {
                return 1;
            }

            $order = self::comparePart($part, $right[$index]);

            if ($order !== 0) {
                return $order;
            }
        }

        return count($left) <=> count($right);
    }

    /**
     * The precedence of two identifiers, with numeric identifiers before text.
     */
    private static function comparePart(string $left, string $right): int
    {
        $leftIsNumber = ctype_digit($left);
        $rightIsNumber = ctype_digit($right);

        if ($leftIsNumber && $rightIsNumber) {
            return (strlen($left) <=> strlen($right)) ?: strcmp($left, $right);
        }

        return ($rightIsNumber <=> $leftIsNumber) ?: strcmp($left, $right);
    }
}

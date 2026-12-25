<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use BackedEnum;
use Closure;
use Domain\Plugins\Enums\DashboardValueType;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Support\PackagePath;

/**
 * What one field of a dashboard may hold.
 */
final readonly class BlockField
{
    /**
     * The most characters of a text in a table, a fact or a number.
     */
    private const int VALUE_LIMIT = 500;

    private const string NAME_PATTERN = '/^[a-z][A-Za-z0-9_-]{0,39}$/D';

    private const string DATE_PATTERN = '/^(\d{4})-(\d{2})-(\d{2})$/D';

    /**
     * @param  Closure(mixed, DashboardPosition): void  $assert  refuses a value that does not fit
     * @param  bool  $isRequired
     */
    private function __construct(
        private Closure $assert,
        public bool $isRequired = true,
    ) {}

    /**
     * Words of at most so many characters.
     */
    public static function text(int $limit): self
    {
        return new self(static function (mixed $value, DashboardPosition $position) use ($limit): void {
            if (! is_string($value) || blank($value)) {
                throw DashboardRefused::wrongAt($position);
            }

            if (mb_strlen($value) > $limit) {
                throw DashboardRefused::tooManyAt($position, mb_strlen($value), $limit);
            }
        });
    }

    /**
     * A number of at least zero, as a bar or a part of a whole takes.
     */
    public static function amount(): self
    {
        return self::fitting(static fn (mixed $value): bool => self::isNumber($value) && $value >= 0);
    }

    /**
     * A whole number from one up, such as that of a line.
     */
    public static function lineNumber(): self
    {
        return self::fitting(self::isLineNumber(...));
    }

    /**
     * A list of numbers of lines.
     */
    public static function lineNumbers(): self
    {
        return self::fitting(static fn (mixed $value): bool => is_array($value)
            && array_is_list($value)
            && array_all($value, self::isLineNumber(...)));
    }

    /**
     * A number or a short text.
     */
    public static function value(): self
    {
        return self::fitting(static fn (mixed $value): bool => self::isNumber($value) || self::isShortText($value));
    }

    /**
     * A value of this type.
     */
    public static function valueOf(DashboardValueType $type): self
    {
        return match ($type) {
            DashboardValueType::Text => self::fitting(self::isShortText(...)),
            DashboardValueType::Number => self::fitting(self::isNumber(...)),
            DashboardValueType::Date => self::date(),
            DashboardValueType::Path => self::path(),
        };
    }

    /**
     * A day, written as 2026-12-24.
     */
    public static function date(): self
    {
        return self::fitting(static fn (mixed $value): bool => is_string($value)
            && preg_match(self::DATE_PATTERN, $value, $day) === 1
            && checkdate((int) $day[2], (int) $day[3], (int) $day[1]));
    }

    /**
     * The path of a file in the project.
     */
    public static function path(): self
    {
        return self::fitting(static fn (mixed $value): bool => self::isShortText($value)
            && PackagePath::isSafe($value));
    }

    /**
     * One of the values of an enum.
     *
     * @param  class-string<BackedEnum>  $enum
     * @return self
     */
    public static function choice(string $enum): self
    {
        $values = array_column($enum::cases(), 'value');

        return self::fitting(in_array(?, $values, true));
    }

    /**
     * Yes or no.
     */
    public static function switch(): self
    {
        return self::fitting(is_bool(?));
    }

    /**
     * A name for a value, such as that of a column.
     */
    public static function name(): self
    {
        return self::fitting(self::isName(...));
    }

    /**
     * The key of a page of the same dashboard.
     */
    public static function page(): self
    {
        return self::fitting(static fn (mixed $value, DashboardPosition $position): bool => in_array(
            $value,
            $position->pages,
            true,
        ));
    }

    /**
     * The id of a tool of the same plugin.
     */
    public static function tool(): self
    {
        return self::fitting(static fn (mixed $value, DashboardPosition $position): bool => is_string($value)
            && isset($position->tools[$value]));
    }

    /**
     * Numbers, each by its name.
     */
    public static function numbersByName(int $limit): self
    {
        return new self(static function (mixed $value, DashboardPosition $position) use ($limit): void {
            $isMap = is_array($value)
                && array_all($value, self::isNumber(?))
                && array_all(array_keys($value), self::isName(?));

            if (! $isMap) {
                throw DashboardRefused::wrongAt($position);
            }

            if (count($value) > $limit) {
                throw DashboardRefused::tooManyAt($position, count($value), $limit);
            }
        });
    }

    /**
     * Entries of one shape, at most so many.
     */
    public static function listOf(BlockShape $shape, int $limit): self
    {
        return new self(static function (mixed $value, DashboardPosition $position) use ($shape, $limit): void {
            if (! is_array($value) || ! array_is_list($value)) {
                throw DashboardRefused::wrongAt($position);
            }

            if (count($value) > $limit) {
                throw DashboardRefused::tooManyAt($position, count($value), $limit);
            }

            foreach ($value as $number => $entry) {
                $shape->assertFits($entry, $position->at($number));
            }
        });
    }

    /**
     * Something the reader of the dashboard judges by itself.
     */
    public static function anything(): self
    {
        return self::fitting(static fn (): bool => true);
    }

    /**
     * The same field, which may be left out.
     */
    public function optional(): self
    {
        return new self($this->assert, isRequired: false);
    }

    /**
     * Refuses a value the field cannot hold.
     */
    public function assertFits(mixed $value, DashboardPosition $position): void
    {
        ($this->assert)($value, $position);
    }

    /**
     * A field that holds what fits.
     *
     * @param  Closure(mixed, DashboardPosition): bool  $fits
     * @return self
     */
    private static function fitting(Closure $fits): self
    {
        return new self(static function (mixed $value, DashboardPosition $position) use ($fits): void {
            if (! $fits($value, $position)) {
                throw DashboardRefused::wrongAt($position);
            }
        });
    }

    /**
     * Whether the value is a number, not one written as text.
     */
    private static function isNumber(mixed $value): bool
    {
        return is_int($value) || is_float($value);
    }

    /**
     * Whether the value can be the number of a line.
     */
    private static function isLineNumber(mixed $value): bool
    {
        return is_int($value) && $value >= 1;
    }

    /**
     * Whether the value is a text that fits in a cell; it may be empty.
     */
    private static function isShortText(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value) <= self::VALUE_LIMIT;
    }

    /**
     * Whether the value has the shape of a name.
     */
    private static function isName(mixed $value): bool
    {
        return is_string($value) && preg_match(self::NAME_PATTERN, $value) === 1;
    }
}

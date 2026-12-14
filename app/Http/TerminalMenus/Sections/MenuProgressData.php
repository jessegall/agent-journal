<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * How far some work is: a bar when its end is known, a spinner with the time so far when it is not.
 */
final class MenuProgressData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'progress';
    }

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  int  $done
     * @param  Option<int>  $total
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int $done,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $total,
    ) {}

    /**
     * The work done of its total, when the total is known.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  int  $done
     * @param  Option<int>  $total
     * @return self
     */
    public static function of(string $key, string $label, int $done, Option $total): self
    {
        return new self($key, $label, $done, $total);
    }
}

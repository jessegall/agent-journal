<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;

/**
 * How far some work is: a bar with its count or percent when its end is known, a spinner with the time so far when it
 * is not. A value may be a {state.name} mark the screen's values fill in.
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
     * @param  int|string  $done
     * @param  Option<int|string>  $total
     * @param  bool  $showsPercent  whether it is the work in hand, drawn with a spinner and its percent
     * @param  Option<string>  $started  when the work began, for the time so far
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int|string $done,
        public readonly Option $total,
        public readonly bool $showsPercent,
        public readonly Option $started,
    ) {}

    /**
     * Work whose end is not known: a spinner.
     */
    public static function spinner(string $key, string $label): self
    {
        return new self(
            $key,
            $label,
            0,
            None::create(),
            false,
            None::create(),
        );
    }

    /**
     * Work done of its total, drawn as a bar with the count beside it.
     */
    public static function bar(string $key, string $label, int|string $done, int|string $total): self
    {
        return new self(
            $key,
            $label,
            $done,
            new Some($total),
            false,
            None::create(),
        );
    }

    /**
     * The work in hand whose end is not known: a spinner and the time since it started.
     */
    public static function workSince(string $key, string $label, string $started): self
    {
        return new self(
            $key,
            $label,
            0,
            None::create(),
            true,
            new Some($started),
        );
    }

    /**
     * The work in hand: a spinner, its bar and percent when its total is known, else the time since it started.
     */
    public static function work(string $key, string $label, string $done, string $total, string $started): self
    {
        return new self(
            $key,
            $label,
            $done,
            new Some($total),
            true,
            new Some($started),
        );
    }
}

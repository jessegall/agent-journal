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
 * The title of a screen with a line under it, both centred.
 */
final class MenuHeaderData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'header';
    }

    /**
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  bool  $isDone  whether a done sign stands before the title, centred with it
     */
    public function __construct(
        public readonly string $title,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $line,
        public readonly bool $isDone,
    ) {}

    /**
     * The header with its title and the line under it, if any.
     *
     * @param  string  $title
     * @param  Option<string>  $line
     * @return self
     */
    public static function of(string $title, Option $line): self
    {
        return new self($title, $line, false);
    }

    /**
     * The header of work that is done: a done sign before its title.
     *
     * @param  string  $title
     * @param  Option<string>  $line
     * @return self
     */
    public static function done(string $title, Option $line): self
    {
        return new self($title, $line, true);
    }
}

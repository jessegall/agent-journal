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
 * A button; a dangerous one is red and asks first.
 */
final class MenuButtonData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'button';
    }

    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $confirm  the question a dangerous button asks first
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $confirm,
    ) {}

    /**
     * The button, with the question a dangerous one asks first.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $confirm
     * @return self
     */
    public static function of(string $key, string $label, Option $confirm): self
    {
        return new self($key, $label, $confirm);
    }
}

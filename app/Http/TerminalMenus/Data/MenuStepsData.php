<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * Steps in one centred row, each with a mark of how it stands: a filled dot when done, a spinner while it runs and an
 * empty circle with its name muted while it waits.
 */
final class MenuStepsData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'steps';
    }

    /**
     * @param  string  $key
     * @param  list<MenuStepData>  $steps
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(MenuStepData::class)]
        public readonly array $steps,
    ) {}

    /**
     * The steps in one row, in their order.
     *
     * @param  string  $key
     * @param  list<MenuStepData>  $steps
     * @return self
     */
    public static function of(string $key, array $steps): self
    {
        return new self($key, $steps);
    }
}

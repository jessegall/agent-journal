<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Sections;

use App\Engine\Data\JournalData;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuKeyData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The last line of a screen: each key with what it does.
 */
final class MenuKeysData extends JournalData implements MenuSection
{
    #[Computed]
    public string $type {
        get => 'keys';
    }

    /**
     * @param  list<MenuKeyData>  $keys
     */
    public function __construct(
        #[DataCollectionOf(MenuKeyData::class)]
        public readonly array $keys,
    ) {}

    /**
     * The keys of the screen.
     *
     * @param  list<MenuKeyData>  $keys
     * @return self
     */
    public static function of(array $keys): self
    {
        return new self($keys);
    }
}

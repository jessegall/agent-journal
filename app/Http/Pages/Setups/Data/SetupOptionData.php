<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Http\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way on that a setup step offers as a card: the choice it makes, its icon, its title and the line under it.
 */
#[TypeScript]
final class SetupOptionData extends JournalData
{
    public function __construct(
        public readonly string $choice,
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $line,
    ) {}

    /**
     * The card that chooses an account provider, under its name.
     */
    public static function ofProvider(AccountProvider $provider, Icon $icon, string $line): self
    {
        return new self($provider->key(), $icon, $provider->label(), $line);
    }
}

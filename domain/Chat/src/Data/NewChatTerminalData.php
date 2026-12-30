<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A program a chat can be started with in the user's own terminal.
 */
#[TypeScript]
final class NewChatTerminalData extends JournalData
{
    /**
     * @param  string  $key  the word after the journal command that starts this program
     * @param  string  $label
     * @param  DriverMarkData  $mark
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly DriverMarkData $mark,
    ) {}

    /**
     * The program of the provider.
     */
    public static function ofProvider(AccountProvider $provider): self
    {
        return new self($provider->key(), $provider->label(), $provider->mark());
    }
}

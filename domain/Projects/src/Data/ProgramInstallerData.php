<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A program a machine can get, with the line that installs it and starts a chat with it.
 */
#[TypeScript]
final class ProgramInstallerData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $command,
    ) {}

    /**
     * The line of the provider's program.
     */
    public static function ofProvider(AccountProvider $provider): self
    {
        $command = "curl -fsSL {$provider->installerAddress()} | sh && journal {$provider->key()}";

        return new self($provider->key(), $provider->label(), $command);
    }
}

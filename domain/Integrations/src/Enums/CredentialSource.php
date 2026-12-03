<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a connected account's credential came from: a token the owner pasted, or the GitHub CLI of a computer.
 */
#[TypeScript]
enum CredentialSource: string
{
    case PastedToken = 'pasted-token';
    case CliHandover = 'cli-handover';

    public function label(): string
    {
        return match ($this) {
            self::PastedToken => 'Pasted token',
            self::CliHandover => 'GitHub token from CLI',
        };
    }
}

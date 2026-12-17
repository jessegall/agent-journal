<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account a sign-in in the add account dialog connected: its name, and the address that gives it another.
 */
#[TypeScript]
final class ConnectedAccountData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $renameUrl,
    ) {}
}

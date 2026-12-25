<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository others reach with an account, on the page of that account.
 */
#[TypeScript]
final class AccountGrantLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $line  where they reach it
     * @param  PageActionData  $stop  takes it back
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $line,
        public readonly PageActionData $stop,
    ) {}
}

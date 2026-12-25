<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A sign-in on the machine of the user that the journal can take over.
 */
#[TypeScript]
final class FoundSignInData extends JournalData
{
    /**
     * @param  string  $line  whose it is, or that it is a key
     * @param  array<string, string>  $answers  what it fills in for the sign-in, by the name of the field
     * @param  PageActionData  $use  makes the line that takes it over
     */
    public function __construct(
        public readonly string $line,
        public readonly array $answers,
        public readonly PageActionData $use,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ElsewhereCardData;
use App\Http\Data\TerminalProgramData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The question after the first account: where the first chat runs, with the two cards and the way past them.
 */
#[TypeScript]
final class SetupWhereData extends JournalData
{
    /**
     * @param  list<TerminalProgramData>  $terminals
     * @param  ElsewhereCardData  $elsewhere
     * @param  string  $terminalHref
     * @param  string  $elsewhereHref
     * @param  SetupActionData  $lookAround
     */
    public function __construct(
        #[DataCollectionOf(TerminalProgramData::class)]
        public readonly array $terminals,
        public readonly ElsewhereCardData $elsewhere,
        public readonly string $terminalHref,
        public readonly string $elsewhereHref,
        public readonly SetupActionData $lookAround,
    ) {}
}

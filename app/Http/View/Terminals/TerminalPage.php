<?php

declare(strict_types=1);

namespace App\Http\View\Terminals;

use App\Terminals\Data\TerminalWindowData;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The terminal page of one agent: the agent whose screen it watches.
 */
#[TypeScript]
final class TerminalPage extends Data
{
    public readonly TerminalWindowData $terminal;

    public function __construct(
        // ----------[ Input ]----------

        #[Hidden]
        public readonly string $agentId,
    ) {
        $this->terminal = TerminalWindowData::build()->agentId($this->agentId)->finish();
    }
}

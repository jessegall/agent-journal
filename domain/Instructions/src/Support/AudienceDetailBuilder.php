<?php

declare(strict_types=1);

namespace Domain\Instructions\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Data\EditorDetailData;
use Domain\Instructions\Contracts\InstructionAudience;

/**
 * Builds the part of the details that says whom an instruction is for.
 */
final readonly class AudienceDetailBuilder
{
    public function __construct(private Journal $journal) {}

    /**
     * The heading with a switch for each group of agents; empty while there are none.
     *
     * @param  string  $instructionKey
     * @return list<EditorDetailData>
     */
    public function of(string $instructionKey): array
    {
        $audiences = $this->journal->extensions()->implementing(InstructionAudience::class)->make();

        $switchesByAudience = array_map(
            static fn (InstructionAudience $audience): array => $audience->switchesFor($instructionKey),
            $audiences,
        );

        $switches = array_merge(...$switchesByAudience);

        if ($switches === []) {
            return [];
        }

        return [EditorDetailData::heading('audience', __('instructions.editor.audience')), ...$switches];
    }
}

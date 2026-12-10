<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionStarted;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\SettledCall;

/**
 * Adds the settled stack's instruction, the top live state's that has one, to a fresh session start, prompt or
 * compaction. A replay never reaches this pipe, and every other hook keeps the context its walk gave.
 *
 * @deprecated
 */
final readonly class ComposeForeground implements Pipe
{
    private const array FRESH_INPUTS = [
        SessionStarted::class,
        PromptSubmitted::class,
        ContextCompacted::class,
    ];

    public function __construct(private AgentTextRenderer $texts) {}

    public function handle(SettledCall $settled): SettledCall
    {
        if (! $settled->isFromInputAmong(self::FRESH_INPUTS)) {
            return $settled;
        }

        $line = $settled->reply->instruction();

        if ($line->isEmpty()) {
            return $settled;
        }

        return $settled->withReply($settled->reply->withContextAdded($this->texts->render($line->get())));
    }
}

<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\RenderedCall;
use App\Drivers\Hooks\CallStages\SettledCall;

/**
 * Renders the driver's reply to the final answer, through the adapter's renderer the call carries.
 *
 * @deprecated
 */
final readonly class RenderReply implements Pipe
{
    public function __construct(private AgentTextRenderer $texts) {}

    public function handle(SettledCall $settled): RenderedCall
    {
        return $settled->rendered($this->texts);
    }
}

<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the page that reads along with an agent.
 */
#[Scoped]
final class NotesAgentRequest extends TestNoteRequest
{
    /**
     * The id of the agent the address names.
     */
    public function agentId(): string
    {
        return (string) $this->route('agent');
    }

    /**
     * The key of the line of its work the viewer opened.
     */
    public function callKey(): string
    {
        return $this->string('call')->toString();
    }
}

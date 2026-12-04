<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Enums\AgentPanel;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A chat page's request: the chat its address names by its inbox, and where the dock's next page starts.
 */
final class ConversationRequest extends FormRequest
{
    /**
     * The request header that names where the dock's next page starts, sent by the chat's own reload.
     */
    private const string DOCK_HEADER = 'X-Journal-Chat-Dock';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The chat the page's address names by its inbox; the chat home names none.
     *
     * @return Option<string>
     */
    public function chosenInbox(): Option
    {
        return $this->routed('conversation');
    }

    /**
     * The agent's panel the address opens beside the chat, or none.
     */
    public function besidePanel(): AgentPanel|null
    {
        $panel = $this->route('beside');

        if (! is_string($panel)) {
            return null;
        }

        return AgentPanel::from($panel);
    }

    /**
     * The agent whose panel the address opens beside the chat; ask besidePanel() first.
     */
    public function besideAgentId(): string
    {
        return (string) $this->route('agent');
    }

    /**
     * The token of the dock's next page, when the user asked for more.
     */
    public function dockToken(): string|null
    {
        return $this->header(self::DOCK_HEADER);
    }

    /**
     * @return Option<string>
     */
    private function routed(string $parameter): Option
    {
        $routed = $this->route($parameter);

        if (! is_string($routed)) {
            return None::create();
        }

        return new Some(strtolower($routed));
    }
}

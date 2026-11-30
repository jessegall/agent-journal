<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Web\Values\WindowVisitState;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A chat page's request: the agent or chat its address names, and where the dock's next page starts.
 */
final class ConversationRequest extends FormRequest
{
    /**
     * The key the chat's own fields travel under in the request headers, the same on both chat pages.
     */
    private const string STATE_KEY = 'chat.conversation';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The chat the page's address names by its inbox; an agent's chat page names none.
     *
     * @return Option<string>
     */
    public function chosenInbox(): Option
    {
        return $this->routed('conversation');
    }

    /**
     * The token of the dock's next page, when the user asked for more.
     */
    public function dockToken(): string|null
    {
        return $this->viewText('dock');
    }

    /**
     * The agent whose chat the page's address names; a conversation's page names none.
     *
     * @return Option<string>
     */
    public function chosenAgent(): Option
    {
        return $this->routed('agent');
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

    private function viewText(string $key): string|null
    {
        $field = WindowVisitState::ofVisit($this)->stateFor(self::STATE_KEY)->fields[$key] ?? null;

        if (is_string($field)) {
            return $field;
        }

        return null;
    }
}

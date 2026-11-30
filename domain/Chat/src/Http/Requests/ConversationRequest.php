<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Web\Values\WindowInstance;
use App\Web\Values\WindowVisitState;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The chat window's own query: the agent it talks to, when one is chosen, the chat, the one agent whose chat a reload
 * reads when it is not the chosen one's, and where the dock's next page starts.
 */
final class ConversationRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['conversation' => [
            'nullable',
            'string',
            'ulid',
        ]];
    }

    /**
     * The chat the page's address names by its inbox, or the query or a window's state when the address names none.
     *
     * @return Option<string>
     */
    public function chosenInbox(): Option
    {
        $routed = $this->route('conversation');
        $addressed = is_string($routed) ? $routed : $this->string('conversation')->toString();
        $chosen = $addressed === '' ? $this->viewText('inbox') : $addressed;

        if ($chosen === null) {
            return None::create();
        }

        return new Some(strtolower($chosen));
    }

    /**
     * The token of the dock's next page, when the user asked for more.
     */
    public function dockToken(): string|null
    {
        return $this->viewText('dock');
    }

    /**
     * The agent whose chat a reload reads, such as a column side by side that is not chosen; the chosen agent's when
     * it names none.
     *
     * @return Option<string>
     */
    public function columnAgent(): Option
    {
        $read = $this->viewText('read');

        if ($read === null) {
            return None::create();
        }

        return new Some(strtolower($read));
    }

    /**
     * The agent whose chat the page's address names, or a window's state when the address names none.
     *
     * @return Option<string>
     */
    public function chosenAgent(): Option
    {
        $routed = $this->route('agent');
        $chosen = is_string($routed) ? $routed : $this->viewText('agent');

        if ($chosen === null) {
            return None::create();
        }

        return new Some(strtolower($chosen));
    }

    private function viewText(string $key): string|null
    {
        $window = WindowInstance::ofVisit($this);
        $instance = $window === null ? 'chat.conversation' : $window->name();
        $field = WindowVisitState::ofVisit($this)->stateFor($instance)->fields[$key] ?? null;

        if (is_string($field)) {
            return $field;
        }

        return null;
    }
}

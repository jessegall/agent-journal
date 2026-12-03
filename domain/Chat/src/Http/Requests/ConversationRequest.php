<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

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
        return ['projectAgent' => ['sometimes', 'ulid']];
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
     * The token of the dock's next page, when the user asked for more.
     */
    public function dockToken(): string|null
    {
        return $this->header(self::DOCK_HEADER);
    }

    public function projectAgent(): string|null
    {
        if (! $this->has('projectAgent')) {
            return null;
        }

        return $this->string('projectAgent')->lower()->toString();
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

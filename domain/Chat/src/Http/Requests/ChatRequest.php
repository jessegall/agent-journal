<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A chat page's request: the chat its address names by its inbox.
 */
#[Scoped]
final class ChatRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The chat the page's address names by its inbox; the chats index names none.
     *
     * @return Option<string>
     */
    public function selectedInbox(): Option
    {
        return $this->routed('chat');
    }

    /**
     * @return Option<string>
     */
    private function routed(string $parameter): Option
    {
        $routed = $this->route($parameter);

        if (! $this->isRoutedText($routed)) {
            return None::create();
        }

        return new Some(strtolower($routed));
    }

    /** @phpstan-assert-if-true string $routed */
    private function isRoutedText(mixed $routed): bool
    {
        return is_string($routed);
    }
}

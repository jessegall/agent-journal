<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Deprecated\Http\Contracts\LiveSubject;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A chat page's request: the chat its address names by its inbox.
 *
 * @deprecated
 */
#[Scoped]
final class ChatRequest extends FormRequest implements LiveSubject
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
     * The inbox the page follows: the chat its address names; none on the chats index.
     */
    public function liveSubject(): string|null
    {
        return $this->selectedInbox()->getOrElse(null);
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

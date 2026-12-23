<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Enums\CardPlace;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The place a user opens a floating card of the chat at.
 */
#[Scoped]
final class PlaceChatCardRequest extends FormRequest
{
    /**
     * The rules the place follows.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['place' => ['required', Rule::enum(CardPlace::class)]];
    }

    /**
     * The key of the card.
     */
    public function cardKey(): string
    {
        return (string) $this->route('card');
    }

    /**
     * Where the card opens from now on.
     */
    public function place(): CardPlace
    {
        return CardPlace::from($this->string('place')->toString());
    }
}

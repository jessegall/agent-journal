<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Support\PlaceAccessRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What somebody types in a chat, with the zone they mean its times in.
 */
#[Scoped]
final class ReadSentenceRequest extends FormRequest
{
    /**
     * Only someone who may write in the chat has a sentence read there, as it can name its members.
     */
    public function authorize(CurrentActor $current, PlaceAccessRegistry $places): bool
    {
        return $places->mayWrite($current->actor(), $this->place());
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'sentence' => ['required', 'string', 'max:'.CreateAutomationDraftData::SENTENCE_LIMIT],
            'timezone' => ['required', 'timezone:all_with_bc'],
        ];
    }

    /**
     * The chat; refused for words that name no record.
     */
    public function place(): RecordReference
    {
        return RecordReference::findInText($this->string('place')->toString())
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * What somebody typed for an automation.
     */
    public function sentence(): string
    {
        return $this->string('sentence')->toString();
    }

    /**
     * The time zone of the browser it was typed in.
     */
    public function timezone(): string
    {
        return $this->string('timezone')->toString();
    }
}

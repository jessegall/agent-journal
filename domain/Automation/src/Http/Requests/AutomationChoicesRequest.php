<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use Domain\Automation\Support\PlaceAccessRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The chat a form of an automation opens in, by its reference.
 */
#[Scoped]
final class AutomationChoicesRequest extends FormRequest
{
    /**
     * Only someone who may write in the chat gets a form there.
     */
    public function authorize(CurrentActor $current, PlaceAccessRegistry $places): bool
    {
        return $places->mayWrite($current->actor(), $this->place());
    }

    /**
     * The chat; refused for words that name no record.
     */
    public function place(): RecordReference
    {
        return RecordReference::findInText($this->string('place')->toString())
            ->getOrThrow(new NotFoundHttpException());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The words of a trigger as they stand in a form.
 */
#[Scoped]
final class TriggerPluralsRequest extends FormRequest
{
    /**
     * The words that were sent.
     *
     * @return list<string>
     */
    public function words(): array
    {
        return array_values(array_filter((array) $this->input('words', []), is_string(...)));
    }
}

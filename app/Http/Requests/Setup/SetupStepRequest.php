<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use App\Http\Pages\Setups\Data\SetupActionData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The visit of a setup step: whether it came back from the step after it.
 */
#[Scoped]
final class SetupStepRequest extends FormRequest
{
    /**
     * Whether the step was opened by going back.
     */
    public function isBackVisit(): bool
    {
        return $this->boolean(SetupActionData::BACK_PARAMETER);
    }

    /**
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}

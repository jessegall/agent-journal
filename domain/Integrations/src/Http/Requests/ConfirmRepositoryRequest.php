<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\Concerns\HasNextStep;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The repository chosen to be cloned.
 */
#[Scoped]
final class ConfirmRepositoryRequest extends SetupRepositoryRequest
{
    use HasNextStep;

    /**
     * The repository is owner/name.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [...parent::rules(), ...self::nextStepRules()];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A change to the signed-in actor's run through the setup the address names: skip, complete or restart.
 */
#[Scoped]
final class RecordSetupProgressRequest extends FormRequest
{
    /**
     * The change must be a skip, a completion or a restart.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['change' => ['required', Rule::enum(SetupRunChange::class)->except([SetupRunChange::Step])]];
    }

    /**
     * The key of the setup the address names.
     */
    public function setupKey(): string
    {
        return (string) $this->route('setup');
    }

    /**
     * The change, at the first stage.
     */
    public function change(): RecordSetupProgressData
    {
        $change = $this->string('change')->toString();

        return RecordSetupProgressData::new(SetupRunChange::from($change), 1);
    }
}

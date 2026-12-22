<?php

declare(strict_types=1);

namespace App\Http\Requests\Setup;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Override;

/**
 * The code somebody typed to set up a new journal, or the whole address that holds it.
 */
#[Scoped]
final class SaveSetupCodeRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:400']];
    }

    /**
     * The refusals the user reads.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return ['code.required' => __('core.requests.setup.save_code.messages.code.required')];
    }

    /**
     * The code, taken from the end of an address when one was pasted.
     */
    public function code(): string
    {
        return Str::of($this->string('code')->toString())->trim()->rtrim('/')->afterLast('/')->lower()->toString();
    }
}

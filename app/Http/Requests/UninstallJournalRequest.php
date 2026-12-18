<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Config;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

/**
 * The uninstall dialog's answer: the journal's name typed to confirm, and whether Docker goes too.
 */
final class UninstallJournalRequest extends FormRequest
{
    /**
     * The name must be the journal's own.
     *
     * @param  string  $journalName
     * @return array<string, mixed>
     */
    public function rules(#[Config('app.name')] string $journalName): array
    {
        return [
            'name' => [
                'required',
                Rule::in([$journalName]),
            ],
            'docker' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    /**
     * The words a wrong name is refused with.
     *
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $wrongName = __('core.requests.uninstall_journal.wrong_name');

        return [
            'name.in' => $wrongName,
            'name.required' => $wrongName,
        ];
    }

    /**
     * Whether Docker is asked to go too.
     */
    public function removesDocker(): bool
    {
        return $this->boolean('docker');
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Settings\InstallationName;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The uninstall dialog's answer: the journal's name typed to confirm, and whether Docker goes too.
 */
#[Scoped]
#[PasswordRequired('core.pages.settings.danger.uninstall.title')]
final class UninstallJournalRequest extends SettingRequest
{
    public function __construct(
        private readonly InstallationName $journalName,
    ) {
        parent::__construct();
    }

    /**
     * The name must be the journal's own.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', Rule::in([$this->journalName->value()])],
            'docker' => ['nullable', 'boolean'],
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
     * Whether Docker goes too.
     */
    public function removesDocker(): bool
    {
        return $this->boolean('docker');
    }
}

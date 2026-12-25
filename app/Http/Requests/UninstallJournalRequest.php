<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Settings\InstallationName;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Override;

/**
 * The uninstall dialog's answer: the journal's name and the password typed to confirm, and whether Docker goes too.
 */
#[Scoped]
final class UninstallJournalRequest extends PasswordConfirmationRequest
{
    public function __construct(
        private readonly InstallationName $journalName,
    ) {
        parent::__construct();
    }

    /**
     * The name must be the journal's own, and the password the user's.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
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
            ...parent::messages(),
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

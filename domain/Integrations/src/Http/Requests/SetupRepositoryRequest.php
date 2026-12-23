<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\Setup\SetupStepRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;

/**
 * The repository the setup's picker chose, as owner/name.
 */
#[Scoped]
class SetupRepositoryRequest extends SetupStepRequest
{
    /**
     * The repository is owner/name.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['repository' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/']];
    }

    /**
     * The repository chosen.
     */
    public function repository(): string
    {
        return (string) $this->validated('repository');
    }

    /**
     * The integration account that offered the repository.
     */
    public function account(): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail((string) $this->route('integration'));
    }
}

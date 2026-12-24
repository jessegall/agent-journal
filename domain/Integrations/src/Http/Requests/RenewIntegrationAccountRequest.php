<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The fresh token that approves the reads of the account the signed address names, with the fingerprints it signed.
 */
#[Scoped]
final class RenewIntegrationAccountRequest extends IntegrationRequest
{
    /**
     * The token is one printable word.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return ['token' => ['required', 'string', 'max:255', 'regex:/\A[!-~]+\z/']];
    }

    /**
     * The account the address names, read once for the visit; not found when it does not exist.
     */
    #[Override]
    public function record(): IntegrationAccount
    {
        return once(fn (): IntegrationAccount => IntegrationAccount::query()->findOrFail($this->recordId()));
    }

    /**
     * The token with the fingerprints of the approved reads and of the reads the account held, as the address signed them.
     */
    public function approval(): RenewIntegrationAccountData
    {
        return RenewIntegrationAccountData::new(
            $this->string('token')->toString(),
            $this->string('approval')->toString(),
            Option::when($this->filled('previous'), $this->string('previous')->toString()),
        );
    }

    /**
     * The route value that holds the account's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'integration';
    }
}

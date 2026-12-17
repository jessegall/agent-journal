<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The fresh token that approves the reads of the account the signed address names, with the fingerprints it signed.
 */
final class RenewIntegrationAccountRequest extends RecordRequest
{
    /**
     * The token is one printable word.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'max:255',
                'regex:/\A[!-~]+\z/',
            ],
        ];
    }

    /**
     * The account the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($this->recordId());
    }

    /**
     * The token with the fingerprints of the approved reads and of the reads the account held, as the address signed them.
     */
    public function approval(): RenewIntegrationAccountData
    {
        return RenewIntegrationAccountData::from([
            'token' => $this->string('token')->toString(),
            'approval' => $this->string('approval')->toString(),
            'previous' => $this->string('previous')->toString(),
        ]);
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

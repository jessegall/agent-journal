<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Override;

/**
 * Builds the add account dialog with every account provider.
 *
 * @implements PageResolver<AddAccountDialogData>
 */
final readonly class AddAccountDialogDataResolver implements PageResolver
{
    public function __construct(private AccountProviderRegistry $providers, private DialogRequest $request) {}

    /**
     * The add account dialog with every provider, or with the one of the account to sign in to again.
     */
    #[Override]
    public function resolve(): AddAccountDialogData
    {
        return $this->request->findRecordId()
            ->map(self::dataOfAccount(...))
            ->getOrCall(fn (): AddAccountDialogData => AddAccountDialogData::ofProviders($this->providers));
    }

    /**
     * The dialog that signs the account in again.
     */
    private static function dataOfAccount(string $accountId): AddAccountDialogData
    {
        $account = Account::query()->findOrFail($accountId);

        return AddAccountDialogData::ofAccount($account);
    }
}

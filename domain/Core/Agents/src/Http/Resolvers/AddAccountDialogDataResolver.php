<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Builds the add account dialog with every account provider.
 *
 * @implements PageResolver<AddAccountDialogData>
 */
final readonly class AddAccountDialogDataResolver implements PageResolver
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private DialogRequest $request,
        private CurrentActor $current,
    ) {}

    /**
     * The add account dialog with every provider, or with the one of the account to sign in to again.
     */
    #[Override]
    public function resolve(): AddAccountDialogData
    {
        return $this->request->findRecordId()
            ->map($this->dataOfAccount(...))
            ->getOrCall(fn (): AddAccountDialogData => AddAccountDialogData::ofProviders($this->providers));
    }

    /**
     * The dialog that signs the account in again, for its owner alone.
     */
    private function dataOfAccount(string $accountId): AddAccountDialogData
    {
        $account = Account::query()->findOrFail($accountId);

        if (! $account->isOwnedBy($this->current->actor())) {
            throw new NotFoundHttpException();
        }

        $latest = AccountLogin::query()->latestRenewalOf([$account->id])->option();

        return AddAccountDialogData::ofAccount($account, $latest->flatMap(
            static fn (AccountLogin $login): Option => $login->failure,
        ));
    }
}

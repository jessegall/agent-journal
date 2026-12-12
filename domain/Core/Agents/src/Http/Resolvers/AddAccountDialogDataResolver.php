<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Override;

/**
 * Builds the add account dialog with every account provider.
 *
 * @implements PageResolver<AddAccountDialogData>
 */
final readonly class AddAccountDialogDataResolver implements PageResolver
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * The add account dialog with every provider, each with how its login is given.
     */
    #[Override]
    public function resolve(): AddAccountDialogData
    {
        return AddAccountDialogData::ofProviders($this->providers);
    }
}

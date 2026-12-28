<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\NewAgentSetup;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * Puts the agent beside the script editor on its hidden profile.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ScriptEditorSetup implements NewAgentSetup
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setUp(string $agentActorId, AccountProvider $driver, string $model, string $effort): void
    {
        $profile = new ScriptEditorProfile();

        $this->profiles->addHiddenAgent($agentActorId, $profile, $driver, $model, $effort);
    }
}

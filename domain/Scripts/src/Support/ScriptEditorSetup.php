<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\NewAgentSetup;
use Domain\Core\Agents\Dto\AgentChoice;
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
    public function setUp(string $agentActorId, AgentChoice $choice): void
    {
        $profile = new ScriptEditorProfile();

        $this->profiles->addHiddenAgent($agentActorId, $profile, $choice->driver, $choice->model, $choice->effort);
    }
}

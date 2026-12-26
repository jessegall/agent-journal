<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\CheckSecrets;
use Domain\Secrets\Models\Secret;
use Override;

/**
 * Gives a check that runs as an agent the values of the secrets the agent can use.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AgentCheckSecrets implements CheckSecrets
{
    public function __construct(
        private SecretStorage $secrets,
        private SecretAccess $access,
        private SecretTokenReader $tokens,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tokensIn(string $command): array
    {
        return array_map(
            static fn (string $name): string => RecordReference::fromText($name)->id,
            $this->tokens->tokensIn($command),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valuesFor(string $agentId, array $secretIds): array
    {
        $values = [];

        foreach (Secret::query()->findMany($secretIds) as $secret) {
            if ($this->access->isOpenTo($secret, $agentId)) {
                $values[$secret->id] = $secret->openWith($this->secrets);
            }
        }

        return $values;
    }
}

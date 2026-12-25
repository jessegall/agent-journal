<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\Contracts\AgentContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The account, model and effort an agent runs on, each by its key.
 */
final class UsedChoiceData extends JournalData
{
    /**
     * @param  string  $accountId
     * @param  string  $provider  the key of the provider of the account
     * @param  string  $model
     * @param  string  $effort
     */
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly string $provider,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * What the agent runs on from its next turn on.
     */
    public static function ofAgent(AgentContract $agent): self
    {
        $provider = new ($agent->driver::provider())();

        return new self($agent->accountId, $provider->key(), $agent->model->key(), $agent->effort->key());
    }

    /**
     * What a turn with the settings runs on.
     */
    public static function ofSettings(SessionSettings $settings): self
    {
        $provider = new ($settings->driver::provider())();

        return new self($settings->accountId, $provider->key(), $settings->model->key(), $settings->effort->key());
    }

    /**
     * Whether both are the same choice.
     */
    public function isSameAs(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }
}

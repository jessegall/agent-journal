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
     * What the agent is to run on after its driver went from one choice to this one: what the driver changed by itself
     * counts, and the rest stays as it was chosen in the journal.
     *
     * @param  self  $before
     * @param  self  $chosen
     * @return self
     */
    public function mergedWith(self $before, self $chosen): self
    {
        $hasNewModel = $this->model !== $before->model;

        // A model chosen in the journal brings an effort of its own, which nobody chose.
        if ($hasNewModel && $this->model === $chosen->model) {
            return $chosen;
        }

        $model = $hasNewModel ? $this->model : $chosen->model;
        $effort = $this->effort === $before->effort ? $chosen->effort : $this->effort;

        return new self($this->accountId, $this->provider, $model, $effort);
    }

    /**
     * The same choice on another model.
     */
    public function onModel(string $model): self
    {
        return new self($this->accountId, $this->provider, $model, $this->effort);
    }

    /**
     * Whether both run the same model, on whatever account.
     */
    public function isOnSameModelAs(self $other): bool
    {
        return $this->model === $other->model;
    }

    /**
     * Whether both are the same choice.
     */
    public function isSameAs(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A provider, model or effort that a new agent cannot run on, with those it can.
 */
final class AgentChoiceRefused extends DomainRefusal
{
    /**
     * Refuses a provider the journal does not have.
     *
     * @param  string  $provider
     * @param  list<string>  $providers
     * @return self
     */
    public static function unknownProvider(string $provider, array $providers): self
    {
        return new self('agent_choice.provider', __('core.engine.drivers.choice_refused.provider', [
            'provider' => $provider,
            'providers' => implode(', ', $providers),
        ]));
    }

    /**
     * Refuses a model that more than one provider runs, so it has to be said which.
     *
     * @param  string  $model
     * @param  list<string>  $providers
     * @return self
     */
    public static function ambiguousModel(string $model, array $providers): self
    {
        return new self('agent_choice.ambiguous_model', __('core.engine.drivers.choice_refused.ambiguous_model', [
            'model' => $model,
            'providers' => implode(', ', $providers),
        ]));
    }

    /**
     * Refuses a model that no driver runs.
     *
     * @param  string  $model
     * @param  list<string>  $models
     * @return self
     */
    public static function unknownModel(string $model, array $models): self
    {
        return new self('agent_choice.model', __('core.engine.drivers.choice_refused.model', [
            'model' => $model,
            'models' => implode(', ', $models),
        ]));
    }

    /**
     * Refuses an effort the chosen model's driver does not have.
     *
     * @param  string  $effort
     * @param  list<string>  $efforts
     * @return self
     */
    public static function unknownEffort(string $effort, array $efforts): self
    {
        return new self('agent_choice.effort', __('core.engine.drivers.choice_refused.effort', [
            'effort' => $effort,
            'efforts' => implode(', ', $efforts),
        ]));
    }
}

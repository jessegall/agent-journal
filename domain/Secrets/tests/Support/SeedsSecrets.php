<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Support;

use Domain\Secrets\Commands\CreateSecret\CreateSecretCommand;
use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Models\Secret;

/**
 * Saves the secrets a test works with.
 */
trait SeedsSecrets
{
    /**
     * A secret of the current actor with the value, under the name.
     */
    protected function savedSecret(string $value, string $name = 'Build server'): Secret
    {
        $data = CreateSecretData::new($name, SecretValueData::new($value));
        $saved = $this->dispatch(new CreateSecretCommand($data));

        return Secret::query()->findOrFail($saved->id);
    }

    /**
     * As many secrets of the current actor as a choice list shows, each with a name of its own.
     */
    protected function fullChoiceOfSecrets(): void
    {
        foreach (range(1, Secret::CHOICE_LIMIT) as $number) {
            $this->savedSecret('made-up-value', "Secret {$number}");
        }
    }
}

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
     * A secret of the current actor with the value.
     */
    protected function savedSecret(string $value): Secret
    {
        $data = CreateSecretData::new('Build server', SecretValueData::new($value));
        $saved = $this->dispatch(new CreateSecretCommand($data));

        return Secret::query()->findOrFail($saved->id);
    }
}

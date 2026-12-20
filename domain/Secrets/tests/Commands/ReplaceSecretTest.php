<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Commands;

use Domain\Secrets\Commands\ReplaceSecret\ReplaceSecretCommand;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Events\SecretReplaced;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReplaceSecretCommand::class)]
final class ReplaceSecretTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_the_new_value_takes_the_place_of_the_old_one_under_the_same_token(): void
    {
        $secrets = $this->fakeSecrets();
        $owner = $this->actor();
        $secret = $this->savedSecret('first');

        $this->recordEvents();

        $this->dispatch(new ReplaceSecretCommand($secret->id, SecretValueData::new('second')));

        $replaced = Secret::query()->findOrFail($secret->id);

        $this->assertSame('second', $secrets->open($replaced->reference, "personal/{$owner->actorId()}"));
        $this->assertFalse($secrets->holds($secret->reference));
        $this->assertSame($secret->token(), $replaced->token());
        $this->assertRaised(SecretReplaced::class);
    }
}

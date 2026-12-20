<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Commands;

use Domain\Secrets\Commands\CreateSecret\CreateSecretCommand;
use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Events\SecretCreated;
use Domain\Secrets\Exceptions\SecretRefused;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateSecretCommand::class)]
final class CreateSecretTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_each_user_has_a_name_once(): void
    {
        $this->fakeSecrets();
        $this->actor();
        $this->recordEvents();

        $this->savedSecret('first');

        $this->assertRaised(SecretCreated::class);
        $this->assertThrows(fn () => $this->savedSecret('second'), SecretRefused::class);

        $this->asActor($this->newActor(), fn () => $this->assertSame(1, $this->savedSecret('third')->count() - 1));
    }

    public function test_a_name_that_shows_the_value_is_refused(): void
    {
        $this->assertThrows(
            static fn () => CreateSecretData::new('Build abc-123', SecretValueData::new('abc-123')),
            SecretRefused::class,
        );
    }

    public function test_a_value_is_one_line_of_at_most_a_thousand_characters(): void
    {
        foreach (['', "one\ntwo", str_repeat('a', 1001)] as $value) {
            $this->assertThrows(static fn () => SecretValueData::new($value), ValidationException::class);
        }
    }
}

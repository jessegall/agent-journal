<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests;

use Domain\Secrets\Contracts\SecretsApi;
use Domain\Secrets\SecretFilters;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(\Domain\Secrets\SecretsApi::class)]
final class SecretsApiTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_a_token_leads_to_its_secret_for_its_owner_alone(): void
    {
        $this->fakeSecrets();

        $ownerId = $this->actor()->actorId();
        $token = $this->savedSecret('first value')->token();
        $secrets = $this->domain(SecretsApi::class);

        $standingFor = SecretFilters::standingFor($token);

        $this->assertSame('Build server', $secrets->findFirst($standingFor->ownedBy($ownerId))->get()->name);
        $this->assertSame('first value', $secrets->valueOf($token, $ownerId)->get());

        $otherId = $this->newActor()->actorId();

        $this->assertTrue($secrets->findFirst($standingFor->ownedBy($otherId))->isEmpty());
        $this->assertTrue($secrets->valueOf($token, $otherId)->isEmpty());
        $this->assertTrue($secrets->valueOf("login {$token}", $ownerId)->isEmpty());
    }
}

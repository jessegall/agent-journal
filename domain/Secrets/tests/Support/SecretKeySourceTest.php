<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Support;

use Domain\Secrets\Support\SecretKeySource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SecretKeySource::class)]
final class SecretKeySourceTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_a_token_leads_to_its_secret_for_its_owner_alone(): void
    {
        $this->fakeSecrets();

        $ownerId = $this->actor()->actorId();
        $token = $this->savedSecret('first value')->token();
        $keys = $this->app->make(SecretKeySource::class);

        $this->assertSame('Build server', $keys->linkTo($token, $ownerId)->get()->name);
        $this->assertSame('first value', $keys->valueOf($token, $ownerId)->get());

        $otherId = $this->newActor()->actorId();

        $this->assertTrue($keys->linkTo($token, $otherId)->isEmpty());
        $this->assertTrue($keys->valueOf($token, $otherId)->isEmpty());
        $this->assertTrue($keys->valueOf("login {$token}", $ownerId)->isEmpty());
    }
}

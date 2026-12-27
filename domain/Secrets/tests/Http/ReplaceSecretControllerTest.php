<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Http;

use Domain\Secrets\Http\Controllers\ReplaceSecretController;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplaceSecretController::class)]
final class ReplaceSecretControllerTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_its_owner_replaces_the_value_and_nobody_else_does(): void
    {
        $this->fakeSecrets();
        $this->actor();

        $secret = $this->savedSecret('first');

        $this->post("/secrets/{$secret->id}/replace", ['value' => 'second'])->assertRedirect();

        $replaced = $secret->fresh()->reference;

        $this->assertNotSame($secret->reference, $replaced);

        $this->actingAs($this->newActor());
        $this->withExceptionHandling();

        $this->post("/secrets/{$secret->id}/replace", ['value' => 'theirs'])->assertNotFound();

        $this->assertSame($replaced, $secret->fresh()->reference);
    }
}

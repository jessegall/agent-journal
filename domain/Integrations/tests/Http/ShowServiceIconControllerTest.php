<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Http\Controllers\ShowServiceIconController;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowServiceIconController::class)]
final class ShowServiceIconControllerTest extends EngineTestCase
{
    public function test_an_icon_that_is_gone_is_missing_and_nobody_sees_one_without_signing_in(): void
    {
        $this->withExceptionHandling();

        $address = route('integrations.icons.show', Str::lower((string) Str::ulid()));

        $this->get($address)->assertRedirect(route('login'));

        $this->actor();

        $this->get($address)->assertNotFound();
    }
}

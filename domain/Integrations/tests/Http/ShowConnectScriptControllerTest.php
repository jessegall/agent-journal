<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(ShowConnectScriptController::class)]
final class ShowConnectScriptControllerTest extends EngineTestCase
{
    /**
     * The start of the header the script sends its code in.
     */
    private const string BEARER = 'Authorization: Bearer ';

    use SeedsIntegrations;

    public function test_a_waiting_code_gets_the_script_that_posts_to_the_connect_route(): void
    {
        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $authorization = self::BEARER.$code;

        $this->get(route('integrations.script', $code))
            ->assertOk()
            ->assertSee(route('integrations.connect'), false)
            ->assertSee($authorization, false);
    }

    public function test_any_different_code_is_not_found(): void
    {
        $this->withExceptionHandling();

        $this->get(route('integrations.script', str_repeat('a', 64)))->assertNotFound();
    }
}

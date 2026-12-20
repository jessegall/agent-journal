<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Http\Controllers\ShowConnectScriptController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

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

    public function test_the_script_fails_when_the_journal_does_not_take_the_token(): void
    {
        $account = $this->waitingAccount($this->actor());
        $script = (string) $this->get(route('integrations.script', $this->codeOf($account->id)))->getContent();

        $withoutQuestions = Str::replaceLast('main "$@"', 'send_token || report_failure', $script);
        $commands = 'gh() { echo a-token; }'.PHP_EOL.'curl() { cat > /dev/null; return 22; }'.PHP_EOL;

        $result = Process::input($commands.$withoutQuestions)->run('sh');

        $this->assertSame(1, $result->exitCode());
        $this->assertStringNotContainsString('a-token', $result->output().$result->errorOutput());
    }

    public function test_the_command_is_one_short_line_with_the_code(): void
    {
        $account = $this->waitingAccount($this->actor());
        $code = $this->codeOf($account->id);

        $address = config('app.url')."/github/{$code}";
        $actual = IntegrationAccount::query()->findOrFail($account->id)->connect_command->get();

        $this->assertSame(
            "curl -fsSL \"{$address}\" | sh",
            $actual,
        );
    }

    public function test_any_different_code_is_not_found(): void
    {
        $this->withExceptionHandling();

        $this->get(route('integrations.script', str_repeat('a', 12)))->assertNotFound();
    }
}

<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Http\Controllers\ShowTunnelLineController;
use Domain\JournalLinks\Models\JournalTunnel;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsSignInLines;

#[TestSubject(ShowTunnelLineController::class)]
final class ShowTunnelLineControllerTest extends EngineTestCase
{
    use RunsSignInLines;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->withExceptionHandling();
        $this->actingOwner();
    }

    public function test_neither_the_key_nor_the_code_shows_in_a_command_line_or_in_what_is_printed(): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', 'authtoken: ngrok_key_1');

        $code = $this->codeFor('ngrok');
        $run = $this->runLine($this->scriptFor($code));
        $shown = $this->homeFile('arguments').$run->output().$run->errorOutput().$this->homeFile('question');

        $this->assertStringNotContainsString('ngrok_key_1', $shown);
        $this->assertStringNotContainsString($code, $shown);
        $this->assertStringContainsString($code, $this->homeFile('header'));
    }

    public function test_nothing_is_sent_without_a_yes(): void
    {
        $this->writeInHome('.config/ngrok/ngrok.yml', 'authtoken: ngrok_key_1');

        $run = $this->runLine($this->scriptFor($this->codeFor('ngrok')), 'n');

        $this->assertSame(0, $run->exitCode());
        $this->assertSame('', $this->homeFile('arguments'));
    }

    public function test_a_machine_without_a_sign_in_is_told_so_and_not_asked(): void
    {
        $run = $this->runLine($this->scriptFor($this->codeFor('tunler')));

        $this->assertSame(1, $run->exitCode());
        $this->assertSame(__('journal-links.tunler.nothing_found')."\n", $run->errorOutput());
        $this->assertSame('', $this->homeFile('question').$this->homeFile('arguments'));
    }

    /**
     * The code of a new line for the service.
     */
    private function codeFor(string $provider, int $number = 1): string
    {
        $this->dispatch(new CreateTunnelLineCommand($provider, $number));

        return JournalTunnel::of($provider)->oneTimeCode()->get();
    }

    /**
     * The script the line fetches.
     */
    private function scriptFor(string $code): string
    {
        return (string) $this->get(route('journal-tunnels.line', $code))->assertOk()->getContent();
    }
}

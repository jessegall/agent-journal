<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\OpenPlayPageController;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenPlayPageController::class)]
final class OpenPlayPageTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    private const array PRESSED = [
        'Sec-Fetch-Site' => 'cross-site',
        'Sec-Fetch-Dest' => 'iframe',
        'Origin' => self::JOURNAL,
        'Sec-CH-UA' => '"Not)A;Brand";v="8", "Chromium";v="153", "Google Chrome";v="153"',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->withExceptionHandling();
    }

    public function test_the_press_opens_the_small_page_once_with_no_cookie_and_its_own_headers(): void
    {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        $page = $this->press($ticket)->assertOk()->assertHeader('Referrer-Policy', 'strict-origin')
            ->assertHeader('Connection-Allowlist', '(response-origin)');

        $policy = (string) $page->headers->get('Content-Security-Policy');

        $this->assertSame([], $page->headers->getCookies());
        $this->assertStringContainsString("frame-src 'self'", $policy);
        $this->assertStringEndsWith('frame-ancestors '.self::JOURNAL, $policy);
        $this->assertStringContainsString('sandbox="allow-scripts"', (string) $page->getContent());
        $this->assertStringContainsString('name="ticket"', (string) $page->getContent());
        $this->assertStringNotContainsString($ticket, (string) $page->getContent());

        $this->press($ticket)->assertForbidden();
    }

    #[TestWith(['Sec-CH-UA', ''])]
    #[TestWith(['Origin', 'null'])]
    #[TestWith(['Sec-Fetch-Dest', 'document'])]
    #[TestWith(['Origin', 'http://elsewhere.test'])]
    #[TestWith(['Sec-Fetch-Site', 'same-site'])]
    #[TestWith(['Sec-Fetch-Site', 'same-origin'])]
    #[TestWith(['Sec-CH-UA', '"Chromium";v="152"'])]
    public function test_another_sender_or_browser_gets_the_one_line_and_the_ticket_stays(
        string $header,
        string $value,
    ): void {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        $refused = $this->press($ticket, [$header => $value])->assertForbidden();

        $this->assertStringNotContainsString('Payment', (string) $refused->getContent());

        $this->press($ticket)->assertOk();
    }

    public function test_a_ticket_sent_by_get_opens_nothing_and_stays(): void
    {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        $this->withHeaders(self::PRESSED)->get(self::DOOR.'/play?ticket='.$ticket)->assertForbidden();
        $this->get(self::DOOR.'/play/screen')->assertForbidden();

        $this->press($ticket)->assertOk();
    }

    /**
     * @param  string  $ticket
     * @param  array<string, string>  $changed
     * @return TestResponse
     */
    private function press(string $ticket, array $changed = []): TestResponse
    {
        return $this->withHeaders([...self::PRESSED, ...$changed])->post(self::DOOR.'/play', ['ticket' => $ticket]);
    }
}

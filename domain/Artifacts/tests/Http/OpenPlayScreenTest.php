<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Commands\TakePlayTicket\TakePlayTicketCommand;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Http\Controllers\OpenPlayScreenController;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenPlayScreenController::class)]
final class OpenPlayScreenTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    private const array FRAMED = [
        'Sec-Fetch-Site' => 'same-origin',
        'Sec-Fetch-Dest' => 'iframe',
        'Origin' => self::DOOR,
    ];

    private const string POLICY = "sandbox allow-scripts; default-src 'none'; script-src 'unsafe-inline'; "
        ."style-src 'unsafe-inline'; font-src data:; base-uri 'none'; form-action 'none'; "
        ."frame-ancestors 'self' http://localhost";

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

    public function test_the_frame_gets_the_playing_file_once_behind_its_wall(): void
    {
        $ticket = $this->frameTicket();

        $screen = $this->open($ticket)->assertOk()
            ->assertHeader('Content-Security-Policy', self::POLICY)
            ->assertHeader('Connection-Allowlist', '()')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-DNS-Prefetch-Control', 'off');

        $this->assertStringContainsString('picture-in-picture=()', (string) $screen->headers->get('Permissions-Policy'));

        $this->assertStringContainsString('data-journal-screen="home"', (string) $screen->getContent());
        $this->assertSame([], $screen->headers->getCookies());

        $this->open($ticket)->assertForbidden();
    }

    #[TestWith(['Origin', 'null'])]
    #[TestWith(['Origin', self::JOURNAL])]
    #[TestWith(['Sec-Fetch-Dest', 'document'])]
    #[TestWith(['Sec-Fetch-Site', 'cross-site'])]
    public function test_only_the_door_s_own_page_gets_it(string $header, string $value): void
    {
        $ticket = $this->frameTicket();

        $this->open($ticket, [$header => $value])->assertForbidden();

        $this->open($ticket)->assertOk();
    }

    /**
     * @return string
     */
    private function frameTicket(): string
    {
        [$user, $id] = $this->playableDesign();
        $take = new TakePlayTicketCommand($this->pageTicket($user, $id), PlayTicketType::Page, self::JOURNAL, self::DOOR);

        return $this->dispatch($take)->get()->frameTicket->get();
    }

    /**
     * @param  string  $ticket
     * @param  array<string, string>  $changed
     * @return TestResponse
     */
    private function open(string $ticket, array $changed = []): TestResponse
    {
        return $this->withHeaders([...self::FRAMED, ...$changed])
            ->post(self::DOOR.'/play/screen', ['ticket' => $ticket]);
    }
}

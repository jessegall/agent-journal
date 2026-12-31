<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Commands\TakePlayTicket\TakePlayTicketCommand;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Http\Controllers\ProbePlayWallController;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProbePlayWallController::class)]
final class ProbePlayWallTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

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

    public function test_the_two_frames_differ_in_the_wall_alone_and_call_one_address(): void
    {
        $of = hash('sha256', $this->frameTicket());
        $walled = $this->get(self::DOOR."/play/probe/walled?of={$of}")->assertOk()
            ->assertHeader('Connection-Allowlist', '()');
        $open = $this->get(self::DOOR."/play/probe/open?of={$of}")->assertOk()
            ->assertHeaderMissing('Connection-Allowlist');

        $this->assertSame($walled->getContent(), $open->getContent());

        $policy = (string) $open->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('connect-src '.self::DOOR.'/play/probe/ping;', $policy);
        $this->assertStringEndsWith("frame-ancestors 'self' ".self::JOURNAL, $policy);

        $this->get(self::DOOR.'/play/probe/ping')->assertNoContent();

        $this->assertSame([], $open->headers->getCookies());
    }

    public function test_a_frame_is_shown_only_for_an_unused_code_and_the_code_stays(): void
    {
        $ticket = $this->frameTicket();
        $of = hash('sha256', $ticket);

        $this->get(self::DOOR.'/play/probe/walled')->assertForbidden();
        $this->get(self::DOOR.'/play/probe/walled?of[]=x')->assertForbidden();
        $this->get(self::DOOR.'/play/probe/walled?of=%ff')->assertForbidden();
        $this->get(self::DOOR.'/play/probe/walled?of='.hash('sha256', 'guessed'))->assertForbidden();
        $this->get(self::DOOR."/play/probe/walled?of={$of}&journal=http://elsewhere.test")->assertOk()
            ->assertDontSee('elsewhere.test');

        $take = new TakePlayTicketCommand($ticket, PlayTicketType::Frame, self::DOOR, self::DOOR);

        $this->assertTrue($this->dispatch($take)->isDefined());
        $this->get(self::DOOR."/play/probe/walled?of={$of}")->assertForbidden();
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
}

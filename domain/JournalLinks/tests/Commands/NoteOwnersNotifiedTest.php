<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use Domain\JournalLinks\Commands\NoteOwnersNotified\NoteOwnersNotifiedCommand;
use Domain\JournalLinks\Commands\RecordTunnelState\RecordTunnelStateCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(NoteOwnersNotifiedCommand::class)]
final class NoteOwnersNotifiedTest extends EngineTestCase
{
    use SeedsJournalTunnels;

    public function test_it_is_kept_until_the_tunnel_is_open_again(): void
    {
        $this->actingOwner();

        $this->fakeSecrets();

        $tunnel = $this->chosenTunnel('tunler');

        $this->dispatch(new NoteOwnersNotifiedCommand($tunnel->id));

        $this->assertTrue($tunnel->refresh()->owners_told_at->isDefined());

        $open = new TunnelReading(TunnelStatus::Open, new Some('https://a.tunler.example'));

        $this->dispatch(new RecordTunnelStateCommand($tunnel->id, $open));

        $this->assertTrue($tunnel->refresh()->owners_told_at->isEmpty());
    }
}

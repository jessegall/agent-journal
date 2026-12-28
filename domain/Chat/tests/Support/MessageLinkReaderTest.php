<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Support\MessageLinkReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(MessageLinkReader::class)]
final class MessageLinkReaderTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['https://journal.example.com/chats/one'])]
    #[TestWith(['http://localhost:3000/'])]
    #[TestWith(['https://journal.local/chats/one'])]
    public function test_an_address_of_the_journal_itself_gets_no_pin(string $own): void
    {
        config(['app.url' => 'https://journal.example.com']);

        $this->openHomeNetworkAt('https://journal.local');

        $pins = $this->app->make(MessageLinkReader::class)->pinsOf("See {$own} and https://docs.example/start.");

        $this->assertSame(
            ['https://docs.example/start'],
            array_map(static fn (CreateChatPinData $pin): string => $pin->destination, $pins),
        );
    }
}

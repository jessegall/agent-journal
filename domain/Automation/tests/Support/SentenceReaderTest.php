<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Automation\Support\SentenceReader;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SentenceReader::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class SentenceReaderTest extends EngineTestCase
{
    use SeedsInbox;

    private RecordReference $chat;

    private string $memberId;

    /**
     * A chat of one member, on a Thursday at noon in Amsterdam.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-24 12:00', 'Europe/Amsterdam'));

        $member = $this->actor();

        $this->memberId = $member->actorId();
        $this->chat = new RecordReference('inbox', $this->openInbox('Talk', [$member])->id);
    }

    public function test_a_day_and_a_time_ask_for_a_request_every_week(): void
    {
        $fields = $this->read('Every Friday at 16:00, tell me what we shipped')->get();

        $this->assertSame(['key' => 'chat.send_message', 'input' => ['text' => 'Tell me what we shipped']], $fields['action']);
        $this->assertSame([
            'type' => 'time',
            'localTime' => '2026-12-25T16:00',
            'timezone' => 'Europe/Amsterdam',
            'repeat' => ['type' => 'chosen_days', 'days' => [5]],
        ], $fields['trigger']);
    }

    #[TestWith(['every thursday at 12:01, tell me more', '2026-12-24T12:01'])]
    #[TestWith(['every thursday at 12:00, tell me more', '2026-12-31T12:00'])]
    #[TestWith(['every monday at 09:00, tell me more', '2026-12-28T09:00'])]
    public function test_it_starts_at_the_first_time_to_come(string $sentence, string $first): void
    {
        $this->assertSame($first, $this->read($sentence)->get()['trigger']['localTime']);
    }

    #[TestWith(['when someone says done, send "It is done"', 'done'])]
    #[TestWith(['When anyone says "all done", send “It is done”', 'all done'])]
    public function test_words_anyone_says_ask_for_a_message(string $sentence, string $phrase): void
    {
        $fields = $this->read($sentence)->get();

        $this->assertSame(['type' => 'said', 'phrase' => $phrase], $fields['trigger']);
        $this->assertSame('It is done', $fields['action']['input']['text']);
    }

    public function test_words_of_a_member_wait_for_that_member_alone(): void
    {
        $name = $this->actor()->name();

        $trigger = $this->read("When {$name} says done, tell me what is left")->get()['trigger'];

        $this->assertSame($this->memberId, $trigger['actorId']);
        $this->assertTrue($this->read('When Nobody Here says done, tell me what is left')->isEmpty());
    }

    #[TestWith(['If it gets worrying, tell them later'])]
    #[TestWith(['Every someday at 16:00, tell me more'])]
    #[TestWith(['Every friday at 25:00, tell me more'])]
    #[TestWith(['Every friday at 16:00, buy milk'])]
    #[TestWith(["Every friday at 16:00, tell me more\nand more"])]
    #[TestWith(['Every friday at 16:00, tell me about [[secret:01abc]]'])]
    #[TestWith(['When are you done?'])]
    public function test_any_other_text_asks_for_nothing(string $text): void
    {
        $this->assertTrue($this->read($text)->isEmpty());
    }

    /**
     * The reading of the sentence in the chat.
     */
    private function read(string $sentence): mixed
    {
        return $this->app->make(SentenceReader::class)->fieldsOf($sentence, $this->chat, 'Europe/Amsterdam');
    }
}

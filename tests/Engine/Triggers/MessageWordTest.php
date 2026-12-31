<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\MessageWord;
use App\Engine\Triggers\SpokenWords;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageWord::class)]
final class MessageWordTest extends EngineTestCase
{
    #[DataProvider('messages')]
    public function test_only_whole_words_in_the_given_forms_match(string $text, bool $isMatch): void
    {
        $condition = new MessageWordConditionData(['transcript', 'transcripts']);
        $facts = new MessageFacts('a', SpokenWords::of($text), MessageSender::User);

        $this->assertSame($isMatch, new MessageWord()->matches($facts, $condition));
    }

    /**
     * A message and whether it holds one of the words.
     *
     * @return array<string, array{string, bool}>
     */
    public static function messages(): array
    {
        return [
            'the plural in capitals' => ['Two TRANSCRIPTS!', true],
            'a longer word' => ['transcription', false],
            'inside a word' => ['manuscripts', false],
            'in a quoted line' => ['> the transcript', false],
        ];
    }

    public function test_a_phrase_matches_its_words_next_to_each_other_in_their_order(): void
    {
        $condition = new MessageWordConditionData(['voice memo']);
        $trigger = new MessageWord();
        $in = static fn (string $text): MessageFacts => new MessageFacts('a', SpokenWords::of($text), MessageSender::User);

        $this->assertTrue($trigger->matches($in('Here is a Voice, memo.'), $condition));
        $this->assertFalse($trigger->matches($in('a memo of my voice'), $condition));
        $this->assertFalse($trigger->matches($in('the voice memos'), $condition));
    }

    public function test_users_and_agents_count_unless_others_are_named(): void
    {
        $trigger = new MessageWord();
        $mine = new MessageWordConditionData(['release']);
        $outside = new MessageWordConditionData(['release'], new Collection([MessageSender::Outside]));
        $fromOutside = new MessageFacts('a', SpokenWords::of('release'), MessageSender::Outside);
        $fromAgent = new MessageFacts('a', SpokenWords::of('release'), MessageSender::Agent);

        $this->assertFalse($trigger->matches($fromOutside, $mine));
        $this->assertTrue($trigger->matches($fromAgent, $mine));
        $this->assertTrue($trigger->matches($fromOutside, $outside));
        $this->assertFalse($trigger->matches($fromAgent, $outside));
    }
}

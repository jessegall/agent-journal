<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\EndedTurn;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\TurnCollector;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnCollector::class)]
final class TurnCollectorTest extends EngineTestCase
{
    public function test_a_completed_turn_without_a_word_has_no_reply(): void
    {
        $collector = new TurnCollector();

        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some(' ')));

        $this->assertTrue($collector->reply()->isEmpty());
    }

    #[TestWith([0, 20])]
    #[TestWith([400_000, 50])]
    #[TestWith([2_000_000, 20])]
    public function test_the_context_fills_up_to_the_size_at_which_it_is_compacted(int $compactWindow, int $percent): void
    {
        $collector = new TurnCollector($compactWindow);

        $collector->fillContext(new ContextUsage(200_000, 1_000_000));

        $this->assertSame($percent, $collector->contextPercent->get());
    }

    public function test_the_tokens_of_a_turn_add_up(): void
    {
        $collector = new TurnCollector();

        $collector->addTokens(1200);
        $collector->addTokens(34);

        $this->assertSame(1234, $collector->usedTokens);
    }

    public function test_a_failed_turn_has_no_reply(): void
    {
        $collector = new TurnCollector();

        $collector->output(new DriverOutput(DriverOutputType::TurnFailed, new Some('Interrupted')));

        $this->assertTrue($collector->reply()->isEmpty());
    }

    public function test_the_reply_holds_every_text_written_in_the_turn_once(): void
    {
        $collector = new TurnCollector();

        $collector->openRun(new RunOrigin('run', 'actor', 'inbox:chat'), []);

        $texts = ['First', 'Second'];

        foreach ($texts as $text) {
            $collector->startText(DriverTextType::Thinking);
            $collector->addWords('A thought');
            $collector->startText(DriverTextType::Reply);
            $collector->addWords($text);
        }

        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some('Second')));

        $this->assertSame(implode("\n\n", $texts), $collector->reply()->get());
    }

    public function test_what_only_closes_an_answer_sent_with_a_tool_is_no_part_of_the_reply(): void
    {
        $collector = new TurnCollector();

        $collector->openRun(new RunOrigin('run', 'actor', 'inbox:chat'), []);

        foreach (['The kernel is Linux.', 'I sent my answer.'] as $text) {
            $collector->startText(DriverTextType::Reply);
            $collector->addWords($text);
        }

        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some('I sent my answer.')));

        $collector->close(new EndedTurn(hasJustReplied: true));

        $this->assertSame('The kernel is Linux.', $collector->reply()->get());
    }

    public function test_the_closing_words_of_a_reply_leave_out_what_was_written_on_the_way(): void
    {
        $collector = new TurnCollector();

        $collector->openRun(new RunOrigin('run', 'actor', 'inbox:chat'), []);

        foreach (['I open the key file.', 'Port 8080.'] as $text) {
            $collector->startText(DriverTextType::Reply);
            $collector->addWords($text);
        }

        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some('Port 8080.')));

        $this->assertSame('Port 8080.', $collector->turnReply()->get()->closingWords->get());

        $collector->close(new EndedTurn(hasJustReplied: true));

        $this->assertTrue($collector->turnReply()->get()->closingWords->isEmpty());
    }

    public function test_a_turn_whose_only_words_close_an_answer_sent_with_a_tool_ends_without_a_reply(): void
    {
        $collector = new TurnCollector();

        $collector->openRun(new RunOrigin('run', 'actor', 'inbox:chat'), []);
        $collector->startText(DriverTextType::Reply);
        $collector->addWords('I sent my answer.');
        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some('I sent my answer.')));

        $this->assertFalse($collector->endedWithoutReply());

        $collector->close(new EndedTurn(hasJustReplied: true));

        $this->assertTrue($collector->endedWithoutReply());
    }

    public function test_what_stands_in_a_message_already_is_left_out_of_the_reply(): void
    {
        $collector = new TurnCollector();

        $collector->openRun(new RunOrigin('run', 'actor', 'inbox:chat'), []);

        foreach (['I look.', 'It is there. I go on.'] as $text) {
            $collector->startText(DriverTextType::Reply);
            $collector->addWords($text);
        }

        $collector->output(new DriverOutput(DriverOutputType::TurnCompleted, new Some('It is there. I go on.')));

        $collector->close(new EndedTurn(lengthsInMessages: [
            'text-1' => 7,
            'text-2' => 12,
        ]));

        $this->assertSame('I go on.', $collector->reply()->get());

        $collector->close(new EndedTurn(lengthsInMessages: [
            'text-1' => 7,
            'text-2' => 21,
        ]));

        $this->assertTrue($collector->reply()->isEmpty());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\TurnTextStream;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Override;

#[EngineTest(TurnTextStream::class)]
final class TurnTextStreamTest extends EngineTestCase
{
    public function test_words_are_gathered_and_passed_on_after_a_moment(): void
    {
        $this->freezeTime();

        $receiver = $this->receiver();
        $stream = new TurnTextStream(new RunOrigin('run', 'actor', 'inbox:chat'), [$receiver]);

        $stream->start(DriverTextType::Thinking);

        $stream->add('I read');
        $stream->add(' the');

        $this->assertSame([], $receiver->pieces);

        $this->travel(200)->milliseconds();

        $stream->add(' file.');

        $this->assertEquals([new TurnTextPiece(DriverTextType::Thinking, 1, 1, implode(['I read', ' the', ' file.']))], $receiver->pieces);
    }

    public function test_a_new_text_gets_the_next_number_and_the_one_before_it_is_passed_on_whole(): void
    {
        $this->freezeTime();

        $receiver = $this->receiver();
        $stream = new TurnTextStream(new RunOrigin('run', 'actor', 'inbox:chat'), [$receiver]);

        $stream->start(DriverTextType::Thinking);
        $stream->add('Ready.');
        $stream->start(DriverTextType::Reply);
        $stream->add('It');
        $stream->finish();
        $stream->add(' works.');
        $stream->finish();

        $this->assertEquals([
            new TurnTextPiece(DriverTextType::Thinking, 1, 1, 'Ready.'),
            new TurnTextPiece(DriverTextType::Reply, 2, 1, 'It'),
            new TurnTextPiece(DriverTextType::Reply, 2, 2, ' works.'),
        ], $receiver->pieces);
    }

    /**
     * A receiver that keeps every piece it was given.
     */
    private function receiver(): TurnTextReceiver
    {
        return new class implements TurnTextReceiver
        {
            /**
             * @var list<TurnTextPiece>
             */
            public array $pieces = [];

            #[Override]
            public function receive(RunOrigin $origin, TurnTextPiece $piece): void
            {
                $this->pieces[] = $piece;
            }
        };
    }
}

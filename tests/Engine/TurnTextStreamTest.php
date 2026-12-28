<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Engine\Sessions\TurnTextStream;
use Carbon\CarbonImmutable;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnTextStream::class)]
final class TurnTextStreamTest extends EngineTestCase
{
    public function test_words_are_gathered_and_passed_on_after_a_moment(): void
    {
        $this->freezeTime();

        $beganAt = CarbonImmutable::now();
        $receiver = $this->receiver();
        $stream = new TurnTextStream(new RunOrigin('run', 'actor', 'inbox:chat'), [$receiver]);

        $stream->start(DriverTextType::Thinking);

        $stream->add('I read');
        $stream->add(' the');

        $this->assertSame([], $receiver->pieces);

        $this->travel(200)->milliseconds();

        $stream->add(' file.');

        $this->assertEquals([new TurnTextPiece(DriverTextType::Thinking, 1, 1, implode(['I read', ' the', ' file.']), $beganAt)], $receiver->pieces);
    }

    public function test_a_new_text_gets_the_next_number_and_the_one_before_it_is_passed_on_whole(): void
    {
        $this->freezeTime();

        $beganAt = CarbonImmutable::now();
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
            new TurnTextPiece(DriverTextType::Thinking, 1, 1, 'Ready.', $beganAt),
            new TurnTextPiece(DriverTextType::Reply, 2, 1, 'It', $beganAt),
            new TurnTextPiece(DriverTextType::Reply, 2, 2, ' works.', $beganAt),
        ], $receiver->pieces);
    }

    public function test_a_key_is_never_passed_on_not_even_the_half_of_it_and_the_next_text_is(): void
    {
        $this->freezeTime();

        $beganAt = CarbonImmutable::now();
        $receiver = $this->receiver();
        $stream = new TurnTextStream(new RunOrigin('run', 'actor', 'inbox:chat'), [$receiver]);

        $stream->start(DriverTextType::Reply);

        foreach (['Use sk', '-abcdefghijkl', 'mnopqrstuvwxyz', ' for it.', ' Done.'] as $words) {
            $this->travel(200)->milliseconds();

            $stream->add($words);
        }

        $stream->finish();

        $stream->start(DriverTextType::Reply);
        $stream->add('Ready');
        $stream->finish();

        $this->assertEquals([
            new TurnTextPiece(DriverTextType::Reply, 1, 1, 'Use ', $beganAt),
            new TurnTextPiece(DriverTextType::Reply, 2, 1, 'Ready', $beganAt->addSecond()),
        ], $receiver->pieces);
    }

    public function test_the_last_word_of_a_text_that_was_cut_off_is_dropped(): void
    {
        $this->freezeTime();

        $beganAt = CarbonImmutable::now();
        $receiver = $this->receiver();
        $stream = new TurnTextStream(new RunOrigin('run', 'actor', 'inbox:chat'), [$receiver]);

        $stream->start(DriverTextType::Thinking);
        $stream->add('I use sk-abc');
        $stream->start(DriverTextType::Reply);

        $this->assertEquals([new TurnTextPiece(DriverTextType::Thinking, 1, 1, 'I use ', $beganAt)], $receiver->pieces);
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

            #[Override]
            public function forget(RunOrigin $origin, Option $openSince = new None()): void
            {
                $this->pieces = [];
            }

            #[Override]
            public function withdraw(RunOrigin $origin): void {}
        };
    }
}

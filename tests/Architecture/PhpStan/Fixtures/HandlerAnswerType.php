<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan\Fixtures;

use App\Bus\Answers\AfterCommit;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\CommandHandler;
use App\Contracts\Events\Event;
use App\Support\Command;
use App\Support\Decisions\Decision;
use Generator;

/**
 * @extends Command<string>
 */
final readonly class DrawCardCommand extends Command {}

/**
 * @extends Command<string>
 */
final readonly class CardCommand extends Command {}

final readonly class CardDrawn implements Event {}

final class ReturnCardHandler implements CommandHandler
{
    public function handle(CardCommand $command): DrawCardCommand
    {
        return new DrawCardCommand();
    }
}

final class YieldCardHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        $card = yield new DrawCardCommand();

        return $card;
    }
}

final class QueueCardHandler implements CommandHandler
{
    /**
     * @return HandlerAnswer<string>
     */
    public function handle(CardCommand $command): HandlerAnswer
    {
        return HandlerAnswer::of('queued')->then(new DrawCardCommand());
    }
}

final class AfterCommitReplyHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        $nothing = yield new AfterCommit(new CardDrawn());

        return $nothing ?? 'drawn';
    }
}

final class WrongTypeHandler implements CommandHandler
{
    public function handle(CardCommand $command): int
    {
        return 3;
    }
}

final class AfterCommitResultHandler implements CommandHandler
{
    public function handle(CardCommand $command): HandlerAnswer
    {
        return HandlerAnswer::of(new AfterCommit(new CardDrawn()));
    }
}

final class DecisionResultHandler implements CommandHandler
{
    public function handle(CardCommand $command): Decision
    {
        return Decision::allow();
    }
}

final class EventResultHandler implements CommandHandler
{
    public function handle(CardCommand $command): CardDrawn
    {
        return new CardDrawn();
    }
}

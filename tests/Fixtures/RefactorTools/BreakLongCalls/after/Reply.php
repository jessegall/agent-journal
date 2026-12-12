<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongCalls;

final class Reply
{
    public function sent(): Message
    {
        return $this->send(new Message(
            'Ada',
            'Hello',
            'today',
        ));
    }

    public function short(): Message
    {
        return $this->send(new Message('Ada', 'Hi'));
    }

    private function send(Message $message): Message
    {
        return $message;
    }
}

final readonly class Message
{
    public function __construct(public string $to, public string $text, public string $when = 'now') {}
}

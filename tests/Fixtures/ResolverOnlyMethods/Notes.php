<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverOnlyMethods;

interface NoteDirectory
{
    public function titleOf(string $id): string;

    public function bodyOf(string $id): string;
}

final class Notes implements NoteDirectory
{
    public function titleOf(string $id): string
    {
        return $id;
    }

    public function bodyOf(string $id): string
    {
        return $id;
    }
}

final class NoteMailer
{
    public function send(string $id): void {}

    public function preview(string $id): string
    {
        return $id;
    }
}

final class NoteStats
{
    public function wordsIn(string $id): int
    {
        return strlen($id);
    }
}

final class NoteTitleResolver extends Resolver
{
    public function __construct(private NoteDirectory $notes, private NoteMailer $mailer, private NoteStats $stats) {}

    public function resolve(): string
    {
        return $this->notes->titleOf('1').$this->mailer->preview('1').$this->stats->wordsIn('1');
    }
}

final class NoteBodyResolver extends Resolver
{
    public function __construct(private NoteDirectory $notes, private NoteStats $stats) {}

    public function resolve(): string
    {
        return $this->notes->bodyOf('1').$this->notes->titleOf('1').$this->stats->wordsIn('1');
    }
}

final class SendNoteHandler
{
    public function __construct(private NoteMailer $mailer) {}

    public function handle(): void
    {
        $this->mailer->send('1');
    }
}

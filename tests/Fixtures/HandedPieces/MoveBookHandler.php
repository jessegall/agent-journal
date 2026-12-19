<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandedPieces;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(MoveBookCommand::class)]
final readonly class MoveBookHandler extends CommandHandler
{
    public function __construct(private WidthReader $widths) {}

    public function handle(MoveBookCommand $command, Shelf $shelf, Actor $actor, MoveBookData $data): Book
    {
        $width = $this->widths->widthOf($data->row);
        $shelf->moveBook($data->row, $actor->actorId(), $command->bookId);
        $book = $shelf->getBook($command->bookId);

        return $shelf->place($book, $actor, $width, $data);
    }
}

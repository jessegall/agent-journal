<?php

declare(strict_types=1);

namespace Domain\Books\Contracts;

use App\Engine\Options\Option;
use Domain\Books\Data\BookWriterData;
use Domain\Books\Data\WriterChatData;

/**
 * Finds the chat of the viewer of a book with its writer.
 */
interface WriterChatSource
{
    /**
     * The chat with the writer; none without one, and for the writer.
     *
     * @param  string  $writerId
     * @param  BookWriterData  $writer
     * @return Option<WriterChatData>
     */
    public function chatWith(string $writerId, BookWriterData $writer): Option;
}

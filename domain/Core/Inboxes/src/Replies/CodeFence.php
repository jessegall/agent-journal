<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Replies;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * Follows the code blocks of a text, line by line.
 */
final class CodeFence
{
    /**
     * The marks that opened the block the lines stand in; none outside a block.
     *
     * @var Option<string>
     */
    private Option $openedWith;

    public function __construct()
    {
        $this->openedWith = new None();
    }

    /**
     * Whether the next line stands in a code block, its opening and closing marks included.
     */
    public function takes(string $line): bool
    {
        $marks = Str::match('/\A {0,3}(`{3,}|~{3,})/', $line);

        foreach ($this->openedWith as $opened) {
            if (str_starts_with($marks, $opened) && trim($line) === $marks) {
                $this->openedWith = new None();
            }

            return true;
        }

        if (Option::fromValue($marks)->isEmpty()) {
            return false;
        }

        $this->openedWith = new Some($marks);

        return true;
    }
}

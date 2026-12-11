<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines;

use App\Deprecated\Bus\Contracts\Pipe;

/**
 * A fixture pipe that drops the first word of a text.
 */
final readonly class DropFirstWord implements Pipe
{
    public function handle(WordText $words): WordText
    {
        $rest = strstr($words->text, ' ');

        return new WordText($rest === false ? '' : ltrim($rest));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SplitLongStrings;

final class Banner
{
    public function text(): string
    {
        $short = 'a short line that fits';
        $text = 'alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha '
            .'alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha alpha';

        return $short.$text;
    }
}

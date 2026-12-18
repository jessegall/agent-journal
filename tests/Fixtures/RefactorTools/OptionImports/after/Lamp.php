<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionImports;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A lamp that names the library's Option, Some and None.
 */
final class Lamp
{
    /**
     * The lamp's shade, if it has one.
     *
     * @return Option<string>
     */
    public function shade(bool $hasShade): Option
    {
        return $hasShade ? new Some('linen') : None::create();
    }

    /**
     * The lamp's columns.
     *
     * @column colour \App\Engine\Options\Option<string>
     */
    public function casts(): array
    {
        return [];
    }
}

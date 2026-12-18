<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionImports;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A shade that names the engine's Option and None.
 */
final class Shade
{
    /**
     * The shade's colour, which it has none of.
     *
     * @return Option<string>
     */
    public function colour(): Option
    {
        return new None();
    }
}

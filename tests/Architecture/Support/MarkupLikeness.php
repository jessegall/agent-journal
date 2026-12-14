<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How pieces of Vue templates are alike, as a finding names it.
 */
enum MarkupLikeness: string
{
    use ComparesSelf;
    case Same = 'same part';

    case Framed = 'same part around other content';

    case Styled = 'same part in another style';

    /**
     * The order of the likenesses, the closest first.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Same => 0,
            self::Framed => 1,
            self::Styled => 2,
        };
    }
}

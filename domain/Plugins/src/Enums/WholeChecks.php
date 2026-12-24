<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How often a plugin checks the whole project by itself, at night.
 */
#[TypeScript]
enum WholeChecks: string
{
    use ComparesSelf;

    case Never = 'never';
    case Weekly = 'weekly';
    case Daily = 'daily';

    /**
     * The days between two checks of the whole project; none when it never runs by itself.
     *
     * @return Option<int>
     */
    public function days(): Option
    {
        return match ($this) {
            self::Never => new None(),
            self::Weekly => new Some(7),
            self::Daily => new Some(1),
        };
    }
}

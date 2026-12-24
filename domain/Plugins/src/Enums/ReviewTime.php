<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many minutes a review may take.
 */
#[TypeScript]
enum ReviewTime: int
{
    use ComparesSelf;

    case Short = 5;
    case Usual = 15;
    case Long = 30;

    /**
     * The minutes in words.
     */
    public function label(): string
    {
        return __('plugins.review_time', ['minutes' => $this->value]);
    }
}

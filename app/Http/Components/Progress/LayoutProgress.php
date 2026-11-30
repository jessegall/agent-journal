<?php

declare(strict_types=1);

namespace App\Http\Components\Progress;

use App\Http\Components\Component\Component;
use App\Http\Components\Progress\Enums\ProgressStyle;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A measured reading drawn by its style: a meter, a counted progress, a share, or an allowance in use, whose readings
 * stand in the detail as a tip.
 */
#[TypeScript]
final class LayoutProgress extends Component
{
    /** @use Buildable<LayoutProgressFields> */
    use Buildable;

    protected const string FIELDS = LayoutProgressFields::class;

    protected const string RENDERER = 'components/Progress/LayoutProgress';

    public function __construct(
        string $key,
        public readonly LayoutProgressData $progress,
        public readonly ProgressStyle $style = ProgressStyle::Meter,
        public readonly string|null $text = null,
        public readonly string|null $detail = null,
    ) {
        parent::__construct($key);
    }
}

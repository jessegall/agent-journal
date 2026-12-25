<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One command of a new tool, as the server reviewed it.
 */
#[TypeScript]
final class ToolCommandReviewData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $problem  why the tool cannot give it; none while it can
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $problem = new None(),
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit as it is filled in now, as the server reviewed it: its key, the commands it gives, why it cannot be saved, and
 * the fingerprint a Save sends back.
 */
#[TypeScript]
final class ToolkitEditorReviewData extends JournalData
{
    /**
     * @param  string  $requested  the name and the pins it reviewed, to tell it from an older one
     * @param  string  $key
     * @param  list<string>  $commands
     * @param  Option<string>  $problem  none when it can be saved
     * @param  Option<string>  $preview  none while it cannot be saved
     */
    public function __construct(
        public readonly string $requested,
        public readonly string $key,
        public readonly array $commands,
        public readonly Option $problem = new None(),
        public readonly Option $preview = new None(),
    ) {}
}

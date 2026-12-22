<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An image's last test of a tool: the key of the toolkit it tested, where its build stands, whether it still runs, and
 * what went wrong when it failed.
 */
#[TypeScript]
final class ImageTestData extends JournalData
{
    /**
     * @param  string  $toolkit
     * @param  ReaderStateData  $state
     * @param  bool  $isRunning
     * @param  Option<string>  $output  none unless the test failed
     */
    public function __construct(
        public readonly string $toolkit,
        public readonly ReaderStateData $state,
        public readonly bool $isRunning,
        public readonly Option $output = new None(),
    ) {}
}

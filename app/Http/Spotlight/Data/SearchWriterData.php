<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One person or agent a search can ask what they wrote.
 */
#[TypeScript]
final class SearchWriterData extends JournalData
{
    /**
     * @param  string  $value  the actor id
     * @param  string  $name
     * @param  Option<string>  $chat  the chat of an agent
     * @param  Option<DriverMarkData>  $mark
     * @param  bool  $isViewer
     * @param  bool  $isAgent
     */
    public function __construct(
        public readonly string $value,
        public readonly string $name,
        public readonly Option $chat,
        public readonly Option $mark,
        public readonly bool $isViewer,
        public readonly bool $isAgent,
    ) {}
}

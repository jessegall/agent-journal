<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat a search can look inside.
 */
#[TypeScript]
final class SearchChatData extends JournalData
{
    /**
     * @param  string  $value  the record the search looks inside, as text
     * @param  string  $label
     * @param  Option<string>  $agent  the name of the chat's agent
     * @param  Option<DriverMarkData>  $mark
     * @param  bool  $isOpen  whether it is the chat the viewer has open
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Option $agent,
        public readonly Option $mark,
        public readonly bool $isOpen,
    ) {}
}

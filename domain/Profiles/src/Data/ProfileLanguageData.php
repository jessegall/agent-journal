<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use Domain\Scripts\Data\ScriptKeywordData;
use Domain\Scripts\Data\ScriptObjectData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script language as it stands now, for editors to highlight and complete from: its keywords, its objects and
 * the digest of the catalogue they came from.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfileLanguageData extends Data
{
    /**
     * @param  list<ScriptKeywordData>  $keywords
     * @param  list<ScriptObjectData>  $objects
     * @param  array<string, list<string>>  $events
     * @param  array<string, list<string>>  $hooks
     * @param  array<string, list<string>>  $commands
     */
    public function __construct(
        #[DataCollectionOf(ScriptKeywordData::class)]
        public readonly array $keywords,
        #[DataCollectionOf(ScriptObjectData::class)]
        public readonly array $objects,
        public readonly string $catalogueDigest,
        public readonly array $events = [],
        public readonly array $hooks = [],
        public readonly array $commands = [],
    ) {}
}

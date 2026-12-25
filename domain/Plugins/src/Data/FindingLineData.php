<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Models\PluginFinding;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One finding among the others of its file: its line, its rule, and the method or constant it is in.
 */
#[TypeScript]
final class FindingLineData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $line
     * @param  string  $rule
     * @param  bool  $isNew
     * @param  Option<string>  $name
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $line,
        public readonly string $rule,
        public readonly bool $isNew,
        public readonly Option $name,
    ) {}

    /**
     * The finding under the name of its rule, with what its line belongs to.
     *
     * @param  PluginFinding  $finding
     * @param  string  $rule
     * @param  Option<string>  $name
     * @return self
     */
    public static function of(PluginFinding $finding, string $rule, Option $name): self
    {
        return self::from([
            'id' => $finding->id,
            'line' => $finding->line,
            'rule' => $rule,
            'isNew' => $finding->is_new === true,
            'name' => $name,
        ]);
    }
}

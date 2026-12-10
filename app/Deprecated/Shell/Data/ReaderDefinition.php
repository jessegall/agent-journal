<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Data\Attributes\Rules\TextList;
use App\Deprecated\Records\Enums\RecordRole;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Shell\Data\RecordRule;

/**
 * A declarative, bounded reader of one check's output: its record rules in order,
 * the summary fields that count results and the one that holds their total, the field that counts failures, and its
 * limits per record and per read.
 *
 * @deprecated
 */
#[TypeScript]
#[MapName(SnakeCaseMapper::class), ValidationOnRead]
final class ReaderDefinition extends Data
{
    /**
     * @param  list<RecordRule>  $rules
     * @param  list<string>  $countFields  the summary fields that partition the total
     */
    public function __construct(
        #[DataCollectionOf(RecordRule::class)]
        public readonly array $rules,
        #[TextList]
        public readonly array $countFields = [],
        public readonly string|null $totalField = null,
        public readonly string|null $failureField = null,
        #[Min(1)]
        public readonly int $maxRecordBytes = 65_536,
        #[Min(1)]
        public readonly int $millisecondBudget = 2_000,
    ) {}

    /**
     * The first rule that accounts for a line, in the order the definition lists them.
     */
    public function ruleFor(string $line): RecordRule|null
    {
        foreach ($this->rules as $rule) {
            if ($rule->matches($line)) {
                return $rule;
            }
        }

        return null;
    }

    public function hasRole(RecordRole $role): bool
    {
        return array_any($this->rules, fn (RecordRule $rule) => $rule->role === $role);
    }
}

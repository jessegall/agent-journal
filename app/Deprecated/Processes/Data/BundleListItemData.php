<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\RuleBundle;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One installed module's rule bundle waiting for the owner, with the exact digest an approval binds.
 *
 * @deprecated
 */
#[TypeScript]
final class BundleListItemData extends Data
{
    /**
     * @param  list<string>  $rules  the operations its rules declare
     */
    public function __construct(
        public readonly string $module,
        public readonly string $version,
        public readonly string $digest,
        public readonly array $rules,
    ) {}

    public static function fromBundle(RuleBundle $bundle): self
    {
        $rules = array_map(fn (ShellRule $rule) => $rule->operation(), $bundle->rules);

        return new self($bundle->module, $bundle->version, $bundle->digest(), $rules);
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill as a generation keeps it: its key and owner, the revision of a stored skill (none for a shipped one), and
 * its rendered markdown with that text's digest.
 *
 * @deprecated
 */
#[TypeScript]
final class GeneratedSkillData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $owner,
        public readonly int|null $revision,
        public readonly string $markdown,
        public readonly string $digest,
    ) {}
}

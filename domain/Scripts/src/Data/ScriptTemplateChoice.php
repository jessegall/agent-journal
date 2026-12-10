<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptTemplateChoice extends Data
{
    public function __construct(
        #[MapInputName('id')]
        public readonly string $key,
        public readonly string $name,
        public readonly string $description,
    ) {}

    public static function ofExample(ScriptExample $example): self
    {
        return new self($example->key, $example->title, $example->group);
    }

    public function matches(string $needle): bool
    {
        return str_contains(mb_strtolower($this->name), $needle)
            || str_contains(mb_strtolower($this->description), $needle);
    }
}

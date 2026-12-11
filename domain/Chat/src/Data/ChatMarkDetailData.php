<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One detail of a chat mark its dialog shows: a value under its label.
 */
#[TypeScript]
final class ChatMarkDetailData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
    ) {}

    /**
     * The details of a mark, in the order the mark keeps them.
     *
     * @param  array<string, string>  $details
     * @return list<self>
     */
    public static function listOf(array $details): array
    {
        $list = [];

        foreach ($details as $label => $value) {
            $list[] = new self($label, $value);
        }

        return $list;
    }
}

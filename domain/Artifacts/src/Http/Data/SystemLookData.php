<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a design system looks in one theme: its ground, its ink, a few drawings and a strip of its colours.
 */
#[TypeScript]
final class SystemLookData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $ground
     * @param  string  $ink
     * @param  list<SystemCardData>  $drawings
     * @param  list<string>  $strip
     */
    public function __construct(
        public readonly string $id,
        public readonly string $ground,
        public readonly string $ink,
        #[DataCollectionOf(SystemCardData::class)]
        public readonly array $drawings,
        public readonly array $strip,
    ) {}
}

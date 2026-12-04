<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One rule as a page may show it: its number, its text, where it stands and whether it still waits for review.
 */
#[TypeScript]
final class RuleView extends Data
{
    /**
     * The reader that opens this rule.
     */
    #[Computed]
    public ReaderPage $reader {
        get => ReaderPage::forRecord("Rule {$this->number}");
    }

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
        public readonly bool $canReview,
    ) {}
}

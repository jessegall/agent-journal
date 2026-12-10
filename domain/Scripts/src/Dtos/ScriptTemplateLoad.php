<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Domain\Scripts\Enums\TemplateInsertion;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
#[ValidationOnRead]
final class ScriptTemplateLoad extends Dto
{
    public function __construct(
        #[Max(120)]
        public readonly string $template,
        public readonly TemplateInsertion $insertion,
        #[Min(0)]
        public readonly int $version,
    ) {}
}

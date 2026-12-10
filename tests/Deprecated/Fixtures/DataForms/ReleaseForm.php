<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataForms;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;

/**
 * A form with a required name, steps read as values, and a version with a default that the form may leave out.
 */
#[ValidationOnRead]
final class ReleaseForm extends Dto
{
    /**
     * @param  list<ReleaseStep>  $steps
     */
    public function __construct(
        #[Required, Max(255)]
        public readonly string $name,
        #[Present, DataCollectionOf(ReleaseStep::class)]
        public readonly array $steps,
        #[Nullable, Min(1)]
        public readonly int $version = 0,
    ) {}
}

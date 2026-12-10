<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataForms;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;

/**
 * One step of a release form: its key and its title, both required.
 */
#[ValidationOnRead]
final class ReleaseStep extends Dto
{
    public function __construct(
        #[Required, Max(64)]
        public readonly string $id,
        #[Required, Max(255)]
        public readonly string $title,
    ) {}
}

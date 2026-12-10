<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Resources;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\IncludesAuthorFields;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A shell receipt as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShellReceiptResource extends Resource
{
    use IncludesAuthorFields;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly int $contractMajor,
        public readonly string $requestKey,
        public readonly string $command,
        public readonly string $fingerprint,
        public readonly ReceiptStatus $status,
        public readonly string|null $refusalCode,
        public readonly string|null $refusalMessage,
        #[MapInputName('answers_until')]
        public readonly CarbonImmutable $repliesUntil,
        public readonly CarbonImmutable|null $refusesUntil = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        public readonly string|null $target = null,
    ) {}
}

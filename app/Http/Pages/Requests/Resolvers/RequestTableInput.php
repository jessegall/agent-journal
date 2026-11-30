<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers;

use App\CommandRules\Enums\RequestStatus;
use App\Http\Pages\Requests\Enums\RequestSort;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RequestTableInput extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string|null $search = null,
        public readonly RequestStatus|null $status = null,
        public readonly RequestSort $sort = RequestSort::Newest,
        #[IntegerType, Min(1)]
        public readonly int $page = 1,
    ) {}

    public function onPage(int $page): self
    {
        return self::from([
            'search' => $this->search,
            'status' => $this->status,
            'sort' => $this->sort,
            'page' => $page,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Receipts;

use App\Http\Pages\PageDataResolver;
use App\Shell\Enums\ReceiptStatus;
use App\Shell\Models\ShellReceipt;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<ReceiptStatus|null>
 */
#[Scoped]
final class WriteReceiptResolver extends PageDataResolver
{
    private function __construct(private readonly string $key) {}

    public static function forKey(string $key): self
    {
        return new self($key);
    }

    protected function resolveValue(): ReceiptStatus|null
    {
        return ShellReceipt::query()->withRequestKey($this->key)->first()?->status;
    }
}

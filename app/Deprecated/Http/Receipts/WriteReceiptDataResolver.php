<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Receipts;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use App\Deprecated\Shell\Models\ShellReceipt;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * @extends PageDataResolver<ReceiptStatus|null>
 *
 * @deprecated
 */
#[Scoped]
final class WriteReceiptDataResolver extends PageDataResolver
{
    private function __construct(private readonly string $key) {}

    public static function forKey(string $key): self
    {
        return new self($key);
    }

    protected function resolveValue(): ReceiptStatus|null
    {
        $receipt = Option::fromValue(ShellReceipt::query()->withRequestKey($this->key)->first());

        return $receipt->map(static fn (ShellReceipt $found) => $found->status)->getOrElse(null);
    }
}

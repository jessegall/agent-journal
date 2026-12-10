<?php

declare(strict_types=1);

namespace App\Http\Receipts;

use App\Http\Pages\PageDataResolver;
use App\Shell\Enums\ReceiptStatus;
use App\Shell\Models\ShellReceipt;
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

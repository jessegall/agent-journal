<?php

declare(strict_types=1);

namespace App\Http\Requests\Log;

use App\Http\Models\RequestLogEntry;
use Illuminate\Container\Attributes\Config;

/**
 * Keeps of the request log only its newest entries, up to the configured limit.
 */
final readonly class RequestLogRetention
{
    public function __construct(#[Config('journal.request_log.limit')]
        private int $limit) {}

    public function prune(): void
    {
        RequestLogEntry::query()->pastNewest($this->limit)->delete();
    }
}

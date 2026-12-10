<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log;

use Illuminate\Http\Request;

/**
 * Marks the request in hand as one that reads the request log, so recording it raises no change of the log it reads.
 *
 * @deprecated
 */
final readonly class RequestLogReading
{
    private const string MARK = 'journal.request_log.read';

    public function __construct(private Request $request) {}

    public function mark(): void
    {
        $this->request->attributes->set(self::MARK, true);
    }

    public static function isMarked(Request $request): bool
    {
        return $request->attributes->getBoolean(self::MARK);
    }
}

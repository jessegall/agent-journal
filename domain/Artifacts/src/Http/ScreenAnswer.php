<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use App\Http\Contracts\WalledAnswer;
use Illuminate\Http\Response;

/**
 * A screen, or a fixed line in its place, with the headers of the second wall from the start.
 */
final class ScreenAnswer extends Response implements WalledAnswer
{
    public function __construct(string $content, int $status = self::HTTP_OK)
    {
        parent::__construct($content, $status);

        ScreenHeaders::apply($this);
    }
}

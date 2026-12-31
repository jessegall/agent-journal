<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Play;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Contracts\WalledAnswer;
use Illuminate\Http\Response;

/**
 * An answer of the door of Play, with its headers from the start and never a cookie.
 */
final class PlayAnswer extends Response implements WalledAnswer
{
    /**
     * @param  int  $status
     * @param  array<string, string>  $headers  the headers of its kind, beside those of every answer
     * @param  Option<string>  $body  none for an answer that only has a status
     */
    public function __construct(int $status, array $headers, Option $body = new None())
    {
        parent::__construct(status: $status, headers: [
            'Content-Type' => 'text/html; charset=utf-8',
            ...PlayHeaders::every(),
            ...$headers,
        ]);

        foreach ($body as $content) {
            $this->setContent($content);
        }
    }

    /**
     * The one line that answers whoever may not open anything, with no word of an artifact.
     */
    public static function refused(): self
    {
        return new self(self::HTTP_FORBIDDEN, PlayHeaders::refusal(), new Some(e(__('artifacts.play.refused'))));
    }
}

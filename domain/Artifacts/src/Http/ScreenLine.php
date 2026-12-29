<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use Symfony\Component\HttpFoundation\Response;

/**
 * The fixed lines that stand in place of a screen, none with a word of an artifact.
 */
enum ScreenLine: string
{
    case Refused = 'screen.refused';
    case Reload = 'screen.reload';
    case GettingReady = 'screen.getting_ready';
    case NotShown = 'screen.not_shown';

    /**
     * The line as the answer of the address.
     */
    public function answer(): ScreenAnswer
    {
        $content = e(__("artifacts.{$this->value}"));

        $status = match ($this) {
            self::Refused, self::Reload => Response::HTTP_NOT_FOUND,
            self::GettingReady, self::NotShown => Response::HTTP_OK,
        };

        return new ScreenAnswer($content, $status);
    }
}

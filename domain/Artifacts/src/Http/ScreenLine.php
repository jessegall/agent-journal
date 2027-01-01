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
    case Busy = 'screen.busy';
    case Gone = 'screen.gone';

    /**
     * The line as the answer of the address.
     */
    public function answer(): ScreenAnswer
    {
        $status = match ($this) {
            self::Refused, self::Reload, self::Gone => Response::HTTP_NOT_FOUND,
            self::GettingReady, self::NotShown, self::Busy => Response::HTTP_OK,
        };

        return new ScreenAnswer($this->page(), $status);
    }

    /**
     * The line in the middle of the frame, in the look of the journal and its light or dark, with no script and nothing
     * loaded.
     */
    private function page(): string
    {
        $line = e(__("artifacts.{$this->value}"));

        $look = $this === self::GettingReady ? 'waiting' : 'still';

        return <<<HTML
            <!doctype html>
            <meta charset="utf-8">
            <meta name="color-scheme" content="light dark">
            <style>
            html { height: 100%; background: #ffffff; color: #625c56; }
            body { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .65em;
                height: 100%; margin: 0; padding: 0 1em; box-sizing: border-box; text-align: center;
                font: max(12px, 1.4vw)/1.4 "Geist", -apple-system, "Segoe UI", system-ui, sans-serif; }
            .waiting::before { content: ""; width: 1.2em; height: 1.2em; box-sizing: border-box; border-radius: 50%;
                border: .17em solid color-mix(in srgb, currentColor 30%, transparent); border-top-color: currentColor;
                animation: spin .9s linear infinite; }
            @keyframes spin { to { transform: rotate(360deg); } }
            @media (prefers-reduced-motion: reduce) { .waiting::before { animation-duration: 3s; } }
            @media (prefers-color-scheme: dark) { html { background: #0f1011; color: #9ca1ab; } }
            </style>
            <body class="{$look}"><span>{$line}</span>
            HTML;
    }
}

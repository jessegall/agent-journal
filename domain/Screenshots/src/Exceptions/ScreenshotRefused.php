<?php

declare(strict_types=1);

namespace Domain\Screenshots\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a screenshot is refused.
 */
final class ScreenshotRefused extends DomainRefusal
{
    /**
     * The refusal for a page written out that is larger than the limit.
     */
    public static function tooLarge(int $kilobytes): self
    {
        $message = __('screenshots.mcp.tools.create.refused.too_large', ['limit' => $kilobytes]);

        return new self('screenshot.too_large', $message);
    }

    /**
     * The refusal for an address that is none of a web page.
     */
    public static function noWebAddress(): self
    {
        return new self('screenshot.no_web_address', __('screenshots.mcp.tools.create.refused.address'));
    }

    /**
     * The refusal for an address of an agent that runs in no container.
     */
    public static function noContainer(): self
    {
        return new self('screenshot.no_container', __('screenshots.mcp.tools.create.refused.no_container'));
    }
}

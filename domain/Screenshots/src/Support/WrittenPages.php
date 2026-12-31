<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Screenshots\Contracts\PageSource;
use Domain\Screenshots\Dto\Page;
use Domain\Screenshots\Exceptions\ScreenshotRefused;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Override;

/**
 * Gives the whole page the agent wrote in the call.
 */
final readonly class WrittenPages implements PageSource
{
    private const int KILOBYTES_LIMIT = 1024;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fields(JsonSchema $schema): array
    {
        return ['html' => $schema->string()->description(__('screenshots.mcp.tools.create.html.description'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pagesOf(Actor $actor, Request $request): array
    {
        if (! $request->filled('html')) {
            return [];
        }

        $html = $request->string('html')->toString();

        if (strlen($html) > self::KILOBYTES_LIMIT * 1024) {
            throw ScreenshotRefused::tooLarge(self::KILOBYTES_LIMIT);
        }

        return [new Page('page', $html)];
    }
}

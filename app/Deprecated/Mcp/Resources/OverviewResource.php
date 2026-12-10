<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Resources;

use App\Deprecated\Mcp\Support\McpOverviewReader;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use App\Deprecated\Mcp\Resources\JournalResource;

/**
 * journal://v1/overview: the same overview as overview_read, as JSON.
 *
 * @deprecated
 */
#[Name('overview')]
#[Uri('journal://v1/overview')]
#[MimeType('application/json')]
#[Description('Your agent and session, the state your stack answers from, and counts of the work you hold.')]
final class OverviewResource extends JournalResource
{
    public function __construct(private readonly McpOverviewReader $overview) {}

    protected function read(Request $request): Response
    {
        $content = $this->overview->read()->structuredContent();
        $json = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Resources;

use App\Mcp\Resources\JournalResource;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Plans\Support\Mcp\PlanReadResult;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Contracts\HasUriTemplate;
use Laravel\Mcp\Support\UriTemplate;

/**
 * @deprecated
 */
#[Name('plan')]
#[MimeType('application/json')]
#[Description('Plan details with the same fields and continuation as plans_read.')]
final class PlanResource extends JournalResource implements HasUriTemplate
{
    private const string TEMPLATE = 'journal://v1/plans/{id}';

    public function __construct(private readonly PlanReadResult $plans) {}

    public function uriTemplate(): UriTemplate
    {
        return new UriTemplate(self::TEMPLATE);
    }

    protected function read(Request $request): Response
    {
        $planId = ToolArgumentSet::uriId($request);

        $view = ToolArgumentSet::query($this->name(), $request, ['view', 'continuation']);

        $content = $this->plans->read($planId, $view)->structuredContent();
        $json = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return Response::text($json);
    }
}

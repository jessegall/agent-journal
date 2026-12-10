<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Resources;

use App\Mcp\Contracts\JobPermissionReader;
use Domain\Documents\Contracts\Reports\ReportPager as ReportPagerContract;
use Domain\Documents\Mcp\Tools\ReadReportTool;
use Domain\Documents\Support\ReportPager;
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
#[Name('report')]
#[MimeType('text/markdown')]
#[Description('The Markdown of a filed report.')]
final class ReportResource extends PublicationResource implements HasUriTemplate
{
    public function __construct(private readonly ReportPagerContract $reports) {}

    public function uriTemplate(): UriTemplate
    {
        return new UriTemplate('journal://v1/reports/{id}');
    }

    public function shouldRegister(JobPermissionReader $permissions, ReadReportTool $reader): bool
    {
        return $permissions->allows($reader);
    }

    protected function read(Request $request): Response
    {
        $id = $this->pathArguments($request, ['id'])->recordReference('id');

        $page = $this->reports->report($id, $this->bodyArguments($request, ReportPager::TOOL));

        return $this->markdown(
            $page,
            $request,
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Resources;

use App\Access\Contracts\ReadGrant;
use App\Mcp\Contracts\JobPermissionReader;
use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Support\Reads\Data\ReadRequest;
use Domain\Documents\Contracts\Documents\DocumentReader as DocumentReaderContract;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Domain\Documents\Repositories\Support\DocumentReader;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Contracts\HasUriTemplate;
use Laravel\Mcp\Support\UriTemplate;

#[Name('document_revision')]
#[MimeType('text/markdown')]
#[Description('The Markdown of one published document revision.')]
final class DocumentRevisionResource extends PublicationResource implements HasUriTemplate
{
    public function __construct(
        private readonly DocumentReaderContract $documents,
        private readonly ReadGrant $reads,
    ) {}

    public function uriTemplate(): UriTemplate
    {
        return new UriTemplate('journal://v1/docs/{id}/revisions/{revision}');
    }

    public function shouldRegister(JobPermissionReader $permissions, ReadDocumentTool $reader): bool
    {
        return $permissions->allows($reader);
    }

    protected function read(Request $request): Response
    {
        $arguments = $this->pathArguments($request, ['id', 'revision']);

        $id = $arguments->recordReference('id');
        $revision = $arguments->recordReference('revision');

        if (! $this->isRevisionInteger($revision)) {
            throw ToolArgumentInvalid::for('revision', 'a positive revision number');
        }

        $this->reads->assertAllowed(new ReadRequest(DocumentReader::TOOL));

        $page = $this->documents->document($id, $this->bodyArguments($request, DocumentReader::TOOL, $revision));

        return $this->markdown(
            $page,
            $request,
        );
    }

    /** @phpstan-assert-if-true int $revision */
    private function isRevisionInteger(mixed $revision): bool
    {
        return is_int($revision);
    }
}

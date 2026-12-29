<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Enums\OwnerGroup;
use App\Mcp\IndexTool;
use Domain\Artifacts\Http\Filters\ArtifactListFilter;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Artifact>
 */
#[Name('artifacts_index')]
#[Description('artifacts.mcp.tools.index.description')]
final class IndexArtifactsTool extends IndexTool
{
    /**
     * {@inheritDoc}
     */
    protected bool $namesOwner = true;

    public function __construct(private readonly CurrentActor $current) {}

    #[Override]
    protected function ownerGroups(): array
    {
        return OwnerGroup::WITHOUT_PROJECT;
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        return Artifact::query()->visibleTo($this->current->actor())->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'type' => $record->type->value,
            'title' => $record->title,
            'version' => $record->version,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ArtifactListFilter::class;
    }
}

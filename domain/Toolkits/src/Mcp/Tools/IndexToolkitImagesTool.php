<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Toolkits\Http\Filters\ImageListFilter;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<ToolkitImage>
 */
#[Name('toolkit_images_index')]
#[Description('toolkits.mcp.tools.images_index.description')]
final class IndexToolkitImagesTool extends IndexTool
{
    protected bool $isNumbered = false;

    public function __construct(private readonly ToolkitChoiceReader $choices) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        return ToolkitImage::query()->orderedByName();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        $item = [
            'image' => $record->id,
            'name' => $record->name,
            'toolkits' => $record->toolkits,
            'state' => $record->status->value,
            'isChanged' => $record->isChanged(),
            'usedBy' => $this->choices->usersOfImage($record->id),
        ];

        foreach ($record->failedBuild() as $build) {
            $item['build'] = $build->id;
            $item['failure'] = $build->problemText();
        }

        return $item;
    }

    #[Override]
    protected function filterType(): string
    {
        return ImageListFilter::class;
    }
}

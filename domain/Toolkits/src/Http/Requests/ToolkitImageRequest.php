<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one image.
 */
#[Scoped]
class ToolkitImageRequest extends RecordRequest
{
    /**
     * The image the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): ToolkitImage
    {
        return once(fn (): ToolkitImage => ToolkitImage::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the image's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'image';
    }
}

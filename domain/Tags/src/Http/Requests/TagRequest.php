<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Requests\RecordRequest;
use Domain\Tags\Models\Tag;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Container;
use Override;

/**
 * The request of a page about one tag.
 */
#[Scoped]
class TagRequest extends RecordRequest
{
    /**
     * The tag the address names; not found when it does not exist or holds only records the viewer may not see.
     */
    #[Override]
    public function record(): Tag
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        return once(fn (): Tag => Tag::query()->openTo($viewer)->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the tag's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'tag';
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Enums\ToolType;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatActivityReader;
use Override;

/**
 * Reads the activity panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatActivityData>>
 */
final readonly class ChatActivityDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatActivityReader $activity) {}

    /**
     * The journal's tools the chat's agents used, the newest first.
     *
     * @return list<ChatActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->activity->callsOf($this->request->runSubject(), ToolType::Journal);
    }
}

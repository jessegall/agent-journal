<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Core\Agents\InboxSubject;
use Override;

/**
 * What the chat's agent is writing when its page opens, to which the page adds the words that follow; none while the
 * agent is not at work.
 *
 * @implements PageResolver<Option<ChatAgentTextData>>
 */
final readonly class ChatAgentTextResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private ChatRequest $request,
        private AgentTextFeed $feed,
        private DriverRunStore $runs,
    ) {}

    /**
     * @return Option<ChatAgentTextData>
     */
    #[Override]
    public function resolve(): Option
    {
        $subject = InboxSubject::of($this->request->record()->id);

        return $this->runs->workingRunOf($subject)
            ->map(static fn (DriverRun $run): RunOrigin => $run->origin())
            ->flatMap($this->feed->textOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }
}

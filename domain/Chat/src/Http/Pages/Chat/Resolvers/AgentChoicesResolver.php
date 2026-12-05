<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Http\Contracts\ScrollPages;
use App\Http\Enums\ScrollReadStatus;
use App\Http\Pages\Resolver;
use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Http\Support\AgentChoiceCursor;
use Domain\Chat\Http\Support\AgentList;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\ScrollMetadata;

/**
 * @extends Resolver<AgentPageData>
 * @implements ScrollPages<AgentPageData>
 */
final class AgentChoicesResolver extends Resolver implements ScrollPages
{
    public const string AFTER = 'agentsAfter';

    public function __construct(
        private readonly AgentList $listing,
        private readonly Encrypter $encryption,
        private readonly AgentChoiceScopeData $scope,
        private readonly AgentPageCursorData|null $after,
        private readonly string|null $token,
        private readonly int $requestId,
    ) {}

    public function resolve(): AgentPageData
    {
        $page = $this->after === null ? $this->listing->firstPageWith([]) : $this->listing->pageAfter($this->after);

        return AgentPageData::from([
            'agents' => $page->agents,
            'next' => $page->next,
            'status' => ScrollReadStatus::Ready,
            'scope' => $this->scope,
            'requestId' => $this->requestId,
        ]);
    }

    public function itemsField(): string
    {
        return 'agents';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $next = $page->next instanceof AgentPageCursorData ? $this->tokenFor($page->next) : null;

        return new ScrollMetadata(self::AFTER, null, $next, $this->token ?? 1);
    }

    private function tokenFor(AgentPageCursorData $next): string
    {
        return $this->encryption->encrypt(new AgentChoiceCursor($this->scope, $this->requestId, $next));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Data\AgentChoiceScopeData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Support\AgentChoiceCursor;
use Domain\Chat\Http\Support\AgentList;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<AgentPageData>
 *
 * @implements ScrollPageResolver<AgentPageData>
 */
#[Scoped]
final class AgentChoicesDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public const string AFTER = 'agentsAfter';

    private function __construct(
        private readonly AgentList $listing,
        private readonly Encrypter $encryption,
        private readonly AgentChoiceScopeData $scope,
        private readonly AgentPageCursorData|null $after,
        private readonly string|null $token,
        private readonly int $requestId,
    ) {}

    public static function forScope(
        AgentChoiceScopeData $scope,
        AgentPageCursorData|null $after,
        string|null $token,
        int $requestId,
    ): self {
        return self::construct(
            scope: $scope,
            after: $after,
            token: $token,
            requestId: $requestId,
        );
    }

    protected function resolveValue(): AgentPageData
    {
        $page = $this->page();

        return AgentPageData::from([
            'agents' => $page->agents,
            'next' => $page->next,
            'status' => ScrollReadStatus::Ready,
            'scope' => $this->scope,
            'requestId' => $this->requestId,
        ]);
    }

    public static function itemsField(): string
    {
        return 'agents';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $next = $this->nextToken($page);

        return new ScrollMetadata(self::AFTER, null, $next, $this->token ?? 1);
    }

    private function page(): AgentPageData
    {
        if ($this->after === null) {
            return $this->listing->firstPageWith([]);
        }

        return $this->listing->pageAfter($this->after);
    }

    private function nextToken(AgentPageData $page): string|null
    {
        if (! $this->hasNextAgentPage($page)) {
            return null;
        }

        return $this->tokenFor($page->next);
    }

    private function tokenFor(AgentPageCursorData $next): string
    {
        return $this->encryption->encrypt(new AgentChoiceCursor(
            $this->scope,
            $this->requestId,
            $next,
        ));
    }

    /**
     * @phpstan-assert-if-true AgentPageCursorData $page->next
     */
    private function hasNextAgentPage(AgentPageData $page): bool
    {
        return $page->next instanceof AgentPageCursorData;
    }
}

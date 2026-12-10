<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Data\ChatScrollScopeData;
use Domain\Chat\Data\DockPageData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Support\Docking\DockPager;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<DockPageData>
 *
 * @implements ScrollPageResolver<DockPageData>
 */
#[Scoped]
final class DockCardsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    private function __construct(
        private readonly DockPager $dock,
        private readonly Inbox $inbox,
        private readonly ChatScrollScopeData $scope,
        private readonly string|null $token,
        private readonly int $requestId,
    ) {}

    public static function forInbox(
        Inbox $inbox,
        ChatScrollScopeData $scope,
        string|null $token,
        int $requestId,
    ): self {
        return self::construct(
            inbox: $inbox,
            scope: $scope,
            token: $token,
            requestId: $requestId,
        );
    }

    protected function resolveValue(): DockPageData
    {
        $page = $this->dock->page($this->inbox, $this->token);

        return DockPageData::from([
            'cards' => $page->cards,
            'more' => $page->more,
            'hasMore' => $page->hasMore,
            'status' => ScrollReadStatus::Ready,
            'scope' => $this->scope->dock,
            'requestId' => $this->requestId,
        ]);
    }

    public static function itemsField(): string
    {
        return 'cards';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata(
            pageName: $this->scope->dockAfter,
            nextPage: $page->hasMore ? $page->more : null,
            currentPage: $this->token ?? 1,
        );
    }
}

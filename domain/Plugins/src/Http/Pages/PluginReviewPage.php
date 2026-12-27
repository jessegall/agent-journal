<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginReviewData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Requests\PluginReleaseShowRequest;
use Domain\Plugins\Http\Requests\PluginRequest;
use Domain\Plugins\Http\Support\PluginReviewReader;
use Domain\Plugins\Models\Plugin;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The review of one release before an owner approves it.
 */
#[TypeScript]
#[Policy(Plugin::class, Authorize::Read)]
#[Route('/plugins/{plugin}/releases/{release}', 'plugins.releases.show')]
#[PageRequest(PluginReleaseShowRequest::class)]
final class PluginReviewPage extends PluginsPageLayout
{
    #[Hidden, FromContainer(PluginRequest::class)]
    public PluginRequest $request;

    #[Hidden, FromContainer(PluginReviewReader::class)]
    public PluginReviewReader $reviews;

    /**
     * What the owner reviews.
     */
    #[Computed]
    public LiveProp|PluginReviewData $review {
        get => DataResolver::liveReadInRecord(
            fn (): PluginReviewData => $this->reviews->read($this->request->release()),
            [PluginEvent::class],
            $this->request->place(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Review';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('plugins.review.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [
            BreadcrumbData::to(__('plugins.domain.title'), route('plugins.index')),
            BreadcrumbData::to(__('plugins.add.title'), route('plugins.add.included')),
        ];
    }
}

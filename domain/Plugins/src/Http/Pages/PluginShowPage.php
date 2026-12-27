<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginRecordData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Events\PluginUpdateEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Requests\PluginRequest;
use Domain\Plugins\Http\Requests\PluginShowRequest;
use Domain\Plugins\Http\Support\PluginRecordReader;
use Domain\Plugins\Models\Plugin;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plugin: the projects it is on for, its releases and what it brings.
 */
#[TypeScript]
#[Policy(Plugin::class, Authorize::Read)]
#[Route('/plugins/{plugin}', 'plugins.show')]
#[PageRequest(PluginShowRequest::class)]
final class PluginShowPage extends PluginsPageLayout
{
    #[Hidden, FromContainer(PluginRequest::class)]
    public PluginRequest $request;

    #[Hidden, FromContainer(PluginRecordReader::class)]
    public PluginRecordReader $records;

    /**
     * The plugin with its projects and releases.
     */
    #[Computed]
    public LiveProp|PluginRecordData $plugin {
        get => DataResolver::liveReadInRecord(
            fn (): PluginRecordData => $this->records->read($this->request->plugin()),
            [PluginEvent::class, PluginUpdateEvent::class],
            $this->request->place(),
        );
    }

    /**
     * The page that adds a release.
     */
    #[Computed]
    public ClosureLazy|string $addHref {
        get => Lazy::closure(fn (): string => route('plugins.add.included'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Show';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->plugin()->displayName();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('plugins.domain.title'), route('plugins.index'))];
    }
}

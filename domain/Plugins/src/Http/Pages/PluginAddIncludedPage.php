<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginOfferData;
use Domain\Plugins\Http\Layouts\PluginAddPageLayout;
use Domain\Plugins\Http\Requests\PluginAddIncludedRequest;
use Domain\Plugins\Http\Support\PluginOffersReader;
use Domain\Plugins\Models\Plugin;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Adds a plugin the journal ships.
 */
#[TypeScript]
#[Policy(Plugin::class, Authorize::Create)]
#[Route('/plugins/add', 'plugins.add.included')]
#[PageRequest(PluginAddIncludedRequest::class)]
final class PluginAddIncludedPage extends PluginAddPageLayout
{
    #[Hidden, FromContainer(PluginOffersReader::class)]
    public PluginOffersReader $offers;

    /**
     * The packages the journal ships.
     *
     * @var ClosureLazy|list<PluginOfferData>
     */
    #[Computed]
    public ClosureLazy|array $included {
        get => DataResolver::lazyReadOf($this->offers->included(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/AddIncluded';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeName(): string
    {
        return 'plugins.add.included';
    }
}

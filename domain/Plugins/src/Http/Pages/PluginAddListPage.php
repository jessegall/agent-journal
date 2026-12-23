<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginListingData;
use Domain\Plugins\Data\PluginRefusalData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Http\Layouts\PluginAddPageLayout;
use Domain\Plugins\Http\Requests\PluginListRequest;
use Domain\Plugins\Http\Support\PluginOffersReader;
use Domain\Plugins\Http\Support\SourcePlace;
use Domain\Plugins\Models\Plugin;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Adds a plugin from a list at an address, which only says where its releases are.
 */
#[TypeScript]
#[Policy(Plugin::class, Authorize::Create)]
#[Route('/plugins/add/list', 'plugins.add.list')]
#[PageRequest(PluginListRequest::class)]
final class PluginAddListPage extends PluginAddPageLayout
{
    #[Hidden, FromContainer(PluginListRequest::class)]
    public PluginListRequest $request;

    #[Hidden, FromContainer(PluginOffersReader::class)]
    public PluginOffersReader $offers;

    /**
     * The address of the list that is read; none until one is given.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $address {
        get => DataResolver::lazyReadOf(fn (): Option => $this->request->address());
    }

    /**
     * The entries of the list, or why it was refused.
     */
    #[Computed]
    public ClosureLazy|PluginListingData $listing {
        get => DataResolver::lazyReadOf($this->read(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/AddList';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeName(): string
    {
        return 'plugins.add.list';
    }

    /**
     * Reads the list at the address, when one is given.
     */
    private function read(): PluginListingData
    {
        $offers = [];
        $refusal = new None();

        foreach ($this->request->address() as $address) {
            try {
                $offers = $this->offers->listed($address);
            } catch (PluginRefused $refused) {
                $host = SourcePlace::hostOf($address);
                $refusal = new Some(PluginRefusalData::of($refused, new Some($host)));
            }
        }

        return PluginListingData::from([
            'offers' => $offers,
            'refusal' => $refusal,
        ]);
    }
}

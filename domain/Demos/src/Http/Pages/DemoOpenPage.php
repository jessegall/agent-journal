<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Demos\Enums\DemoAddressCheck;
use Domain\Demos\Events\DemoEvent;
use Domain\Demos\Http\Data\DemoLaunchData;
use Domain\Demos\Http\Middleware\OpenDemoHeaders;
use Domain\Demos\Http\Requests\DemoOpenPageRequest;
use Domain\Demos\Http\Resolvers\DemoLaunchReader;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoAddress;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page in the new tab that opens a demo: it wakes one that sleeps, shows it start and sends the browser on with a
 * one-time code.
 */
#[TypeScript]
#[PageRequest(DemoOpenPageRequest::class)]
#[Route('/demos/{slug}/open', 'demos.open', [OpenDemoHeaders::class])]
final class DemoOpenPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(DemoOpenPageRequest::class)]
    public DemoOpenPageRequest $request;

    #[Hidden, FromContainer(DemoLaunchReader::class)]
    public DemoLaunchReader $reader;

    /**
     * The page takes the whole screen, without the journal's sidebar.
     */
    #[Computed]
    public ClosureLazy|bool $isFullScreen {
        get => Lazy::closure(static fn (): bool => true);
    }

    /**
     * Where the demo stands, read again when its run changes.
     */
    #[Computed]
    public LiveProp|DemoLaunchData $launch {
        get => DataResolver::liveReadWithLateEvents($this->reader->read(...), $this->runEvents(...));
    }

    #[Computed]
    public ClosureLazy|string $name {
        get => Lazy::closure(fn (): string => $this->request->demo()->name);
    }

    /**
     * Whether a visit from the journal or the address bar, in a tab of its own, may wake a demo by itself.
     */
    #[Computed]
    public ClosureLazy|bool $isWakingVisit {
        get => Lazy::closure(fn (): bool => in_array($this->request->header('Sec-Fetch-Site'), ['same-origin', 'none'], true)
            && $this->request->header('Sec-Fetch-Dest') === 'document');
    }

    #[Computed]
    public ClosureLazy|bool $canStart {
        get => Lazy::closure(fn (): bool => $this->request->manages());
    }

    /**
     * Whether the last one-time code was used or too old.
     */
    #[Computed]
    public ClosureLazy|bool $isExpired {
        get => Lazy::closure(fn (): bool => $this->request->query->has('again'));
    }

    /**
     * The check of the demo's address that failed, when one did.
     *
     * @var ClosureLazy|Option<DemoAddressCheck>
     */
    #[Computed]
    public ClosureLazy|Option $failedCheck {
        get => DataResolver::lazyReadOf($this->failedCheck(...));
    }

    #[Computed]
    public ClosureLazy|string $exchangeHref {
        get => Lazy::closure(fn (): string => $this->addressOf().'/_journal/open');
    }

    #[Computed]
    public ClosureLazy|string $probeHref {
        get => Lazy::closure(fn (): string => $this->addressOf().'/_journal/check');
    }

    #[Computed]
    public ClosureLazy|string $wakeHref {
        get => Lazy::closure(fn (): string => route('demos.wake', $this->request->demo()->slug));
    }

    #[Computed]
    public ClosureLazy|string $startHref {
        get => Lazy::closure(fn (): string => route('demos.start', $this->request->demo()->slug));
    }

    #[Computed]
    public ClosureLazy|string $ticketHref {
        get => Lazy::closure(fn (): string => route('demos.ticket', $this->request->demo()->slug));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'demos/Open';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('demos.open.title', ['name' => $this->request->demo()->name]);
    }

    /**
     * The page stands alone, without the journal's sidebar or top bar.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * @return Option<DemoAddressCheck>
     */
    private function failedCheck(): Option
    {
        return Option::fromValue(DemoAddressCheck::tryFrom($this->request->string('failed')->value()));
    }

    /**
     * @return string
     */
    private function addressOf(): string
    {
        return DemoAddress::originOf($this->request->demo()->hostName);
    }

    /**
     * @return list<string>
     */
    private function runEvents(): array
    {
        $place = RecordReference::to(Demo::class, $this->request->demo()->demoId);

        return [DataResolver::broadcastNameAt(DemoEvent::class, $place)];
    }
}

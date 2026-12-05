<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Actors\CurrentUser;
use App\Http\Attributes\Live;
use App\Http\Contracts\LivePageProps as LivePagePropsContract;
use App\Http\Dtos\LiveListeners;
use App\Http\Enums\PageData;
use App\Http\Pages\Resolvers\UserResolver;
use Closure;
use Inertia\LiveProp;
use Inertia\ResponseFactory;
use Inertia\SupportsLiveUpdates;
use PhpOption\Option;
use Spatie\LaravelData\Data;

/**
 * Inertia props that refresh when the viewer's page changes: each is marked live on the viewer's own channel, and a
 * guest, who has no channel, gets the same prop unmarked.
 */
final readonly class LivePageProps implements LivePagePropsContract
{
    public function __construct(private UserResolver $users, private ResponseFactory $inertia) {}

    /**
     * A prop read on every visit that does not leave it out.
     */
    public function value(Closure $read, Live|null $live = null): LiveProp|Closure
    {
        return $this->listeners($live)
            ->map(fn (LiveListeners $listeners) => $this->inertia->live($read, $listeners->events, $listeners->channel))
            ->getOrElse($read);
    }

    public function version(PageData $data): LiveProp|Closure
    {
        return $this->readOn($data, $this->readVersion(...));
    }

    /**
     * A page object's props, those named read again whenever the viewer's page changes, such as a list whose rows a
     * job finishes while the page is open.
     *
     * @param  list<string>  $liveProps
     * @return array<string, mixed>
     */
    public function page(Data $page, array $liveProps): array
    {
        $props = $page->toArray();

        foreach ($liveProps as $name) {
            if (! array_key_exists($name, $props)) {
                continue;
            }

            $value = $props[$name];

            if ($value instanceof SupportsLiveUpdates) {
                $props[$name] = $this->mark($value);

                continue;
            }

            $props[$name] = $this->value($value instanceof Closure ? $value : fn () => $value);
        }

        return $props;
    }

    /**
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @return T
     */
    public function mark(SupportsLiveUpdates $value, Live|null $live = null): SupportsLiveUpdates
    {
        $marked = $this->listeners($live)->map(fn (LiveListeners $listeners) => $listeners->mark($value));

        return $marked->getOrElse($value);
    }

    public function readOn(PageData $data, Closure $read): LiveProp|Closure
    {
        return $this->users->resolve()
            ->map(fn (CurrentUser $user) => $this->readFor($user, $data, $read))
            ->getOrElse($read);
    }

    private function readFor(CurrentUser $user, PageData $data, Closure $read): LiveProp
    {
        $listeners = LiveListeners::forData($user->id, $data);

        return $this->inertia->live($read, $listeners->events, $listeners->channel);
    }

    private function readVersion(): string
    {
        return (string) hrtime(true);
    }

    /**
     * @return Option<LiveListeners>
     */
    private function listeners(Live|null $live): Option
    {
        return $this->users->resolve()->map(
            fn (CurrentUser $user) => LiveListeners::pageChanges($user->id, $live->events ?? []),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use App\Http\Attributes\Live;
use App\Http\Enums\PageData;
use Closure;
use Inertia\LiveProp;
use Inertia\SupportsLiveUpdates;
use Spatie\LaravelData\Data;

/**
 * What the domains use of the Web area's live props: page props read again over Reverb whenever the viewer's page
 * changes, so a page waits for a change instead of polling for it.
 */
interface LivePageProps
{
    /**
     * A prop read on every visit that does not leave it out.
     */
    public function value(Closure $read, Live|null $live = null): LiveProp|Closure;

    /**
     * Marks the props live on the viewer's channel, read again when it reports a change.
     */
    public function readOn(PageData $data, Closure $read): LiveProp|Closure;

    /**
     * The version of the live props the page was rendered with.
     */
    public function version(PageData $data): LiveProp|Closure;

    /**
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @return T
     */
    public function mark(SupportsLiveUpdates $value, Live|null $live = null): SupportsLiveUpdates;

    /**
     * A page object's props, those named read again whenever the viewer's page changes.
     *
     * @param  list<string>  $liveProps
     * @return array<string, mixed>
     */
    public function page(Data $page, array $liveProps): array;
}

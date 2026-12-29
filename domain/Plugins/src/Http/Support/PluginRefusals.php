<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Responses\Contracts\PageActionResponder;
use Closure;
use Domain\Plugins\Data\PluginRefusalData;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Http\RedirectResponse;
use Illuminate\Container\Attributes\Scoped;

/**
 * Runs a change of a plugin for a page and, when it is refused, goes back to the page with why, which the page shows in
 * its place and not as a toast.
 */
#[Scoped]
final readonly class PluginRefusals
{
    /**
     * The flash value the pages of the plugins read a refusal from.
     */
    public const string VALUE_NAME = 'pluginRefusal';

    public function __construct(private PageActionResponder $responder) {}

    /**
     * The answer of the change, or back to the page with why it was refused; a source that cannot be reached is named.
     *
     * @param  Closure(): RedirectResponse  $change
     * @param  Option<string>  $source
     * @return RedirectResponse
     */
    public function answerOf(Closure $change, Option $source = new None()): RedirectResponse
    {
        try {
            return $change();
        } catch (PluginRefused $refused) {
            return $this->responder->backWithValue(self::VALUE_NAME, PluginRefusalData::of($refused, $source));
        }
    }
}

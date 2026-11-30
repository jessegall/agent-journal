<?php

declare(strict_types=1);

namespace App\Http\Windows;

use App\Asks\AskReader;
use App\Asks\Data\AskInboxPaneData;
use App\Asks\Data\AskPreviewData;
use App\Models\Asks\Ask;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;
use App\Web\Creation\SurfaceAttributeMap;
use App\Web\Values\PaneExcerpt;

final readonly class AskInboxWindowBuilder implements ContextWindowBuilder
{
    public function __construct(private AskReader $asks, private SurfaceAttributeMap $policies) {}

    public function build(SurfaceContext $context): AskInboxWindow
    {
        $props = $this->pane();

        return AskInboxWindow::from([
            'key' => $context->window?->name() ?? 'web-askinboxwindow',
            'props' => $props,
        ]);
    }

    private function pane(): AskInboxPaneData
    {
        $policy = $this->policies->forType(AskInboxPaneData::class);
        $asks = $this->asks->preview($policy->limitFor('items'));

        $items = array_values($asks->map(fn (Ask $ask) => AskPreviewData::build()
            ->id($ask->id)
            ->excerpt(PaneExcerpt::of($ask->body))
            ->isOpen($ask->open)
            ->finish())->all());

        return AskInboxPaneData::build()
            ->items($items)
            ->inboxUrl(route('web.asks', absolute: false))
            ->finish();
    }
}

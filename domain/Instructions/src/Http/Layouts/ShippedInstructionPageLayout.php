<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\EditorTextData;
use App\Http\Layouts\EditorPageLayout;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * One instruction the journal or a domain ships, on its full page. It is only read.
 */
abstract class ShippedInstructionPageLayout extends EditorPageLayout
{
    #[Hidden, FromContainer(ShippedInstructionRequest::class)]
    public ShippedInstructionRequest $request;

    #[Override]
    final public function title(): string
    {
        return $this->request->piece()->label();
    }

    #[Override]
    final protected function textOf(): EditorTextData
    {
        $piece = $this->request->piece();

        return EditorTextData::from([
            'key' => $piece->key,
            'title' => $piece->label(),
            'shownTitle' => $piece->label(),
            'titleName' => 'name',
            'body' => $piece->textUnderTitle(),
            'textVersion' => 1,
            'authorName' => $piece->section->label(),
            'authorLine' => __('instructions.shipped.about'),
        ]);
    }

    #[Override]
    final protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('instructions.title'), route('instructions.index'))];
    }

    #[Override]
    final protected function panelLayout(): string
    {
        return ShippedInstructionPanelPageLayout::class;
    }

    #[Override]
    final protected function textHref(): string
    {
        return route('instructions.built-in', $this->routeValues());
    }

    #[Override]
    final protected function routeValues(): array
    {
        return ['piece' => $this->request->piece()->key];
    }

    #[Override]
    final protected function reloadSignals(): array
    {
        return [];
    }

    #[Override]
    final protected function openPanelPage(): Option
    {
        $isPanel = in_array($this->panelLayout(), Reflector::of(static::class)->typeNames(), true);

        return Option::when($isPanel, static::class);
    }
}

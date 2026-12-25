<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Help\HelpHitReader;
use App\Http\Requests\HelpRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A page of the help: what every page of it shares is its name and one search through all of it.
 */
abstract class HelpPageLayout extends ReadingPageLayout
{
    #[Hidden, FromContainer(HelpRequest::class)]
    public HelpRequest $request;

    #[Hidden, FromContainer(HelpHitReader::class)]
    public HelpHitReader $hits;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function name(): string
    {
        return __('core.http.help.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function searchLabel(): Option
    {
        return new Some(__('core.http.help.search'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function hitGroups(): array
    {
        return $this->hits->groupsWith($this->request->words());
    }
}

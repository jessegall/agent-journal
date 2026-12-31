<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Domains\Contracts\ViewerPages;
use App\Engine\Domains\RoutedPage;
use Illuminate\Support\Arr;
use Override;

/**
 * The pages of a viewer, who may be focused and then misses a few.
 */
final readonly class NotesPageFilter implements ViewerPages
{
    private const array HIDDEN = ['chats.index', 'skills.index'];

    private const array OUT_OF_MENU = ['documents.index'];

    public function __construct(private bool $isFocused) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sees(RoutedPage $page): bool
    {
        if (! $this->isFocused) {
            return true;
        }

        $isFocusList = $page->routeName === 'test-notes.index'
            && Arr::get($page->parameters, 'title') === NotesVisibility::FOCUS;

        return ! $isFocusList && ! in_array($page->routeName, self::HIDDEN, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function showsInMenu(RoutedPage $page): bool
    {
        return ! $this->isFocused || ! in_array($page->routeName, self::OUT_OF_MENU, true);
    }
}

<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Navigation;
use App\Enums\Icon;
use Override;

/**
 * Puts the tasks and the notes first in the side navigation, the titles of the notes with the documents under a heading of
 * their own, folds the instructions and the skills away, and leaves the toolkits out.
 */
final readonly class NotesNavigation implements NavigationExtension
{
    /**
     * What names the group that folds its pages away.
     */
    public const string FOLDED = 'test-extension-more';

    /**
     * What names the group with a heading.
     */
    public const string HEADING = 'test-extension-writing';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrange(Navigation $navigation): Navigation
    {
        return $navigation
            ->withGroup(
                self::FOLDED,
                __('test_extension.navigation.more'),
                Icon::Layers,
                'skills.index',
                'instructions.index',
            )
            ->withHeading(
                self::HEADING,
                __('test_extension.navigation.writing'),
                NoteTitleReader::KEY,
                'documents.index',
            )
            ->startingWith('tasks.index', 'test-notes.index', self::HEADING)
            ->hiding('toolkits.images.index');
    }
}

<?php

declare(strict_types=1);

namespace Domain\TestExtension;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Chat\ChatDomain;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Tunnels\Harbor;
use Override;

/**
 * Journal Test Extension: notes, on a page of their own and beside every chat, in a journal without scripts.
 */
#[Registers(
    models: ['test-note' => Note::class],
    commands: [CreateTestNoteCommand::class],
    pages: [NotesIndexPage::class],
    extensions: [Harbor::class],
    disables: [ScriptsDomain::class],
)]
final readonly class TestExtensionDomain implements Domain, SharedPropsProvider
{
    #[Override]
    public function title(): string
    {
        return __('test_extension.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('test_extension.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ChatDomain::class], optional: [JournalLinksDomain::class]);
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('test-notes.index', __('test_extension.navigation.label'), Icon::Lines, position: 5),
        );
    }

    #[Override]
    public function sharedProps(): array
    {
        return ['notes' => static fn (): array => Note::query()->latest('id')->pluck('title')->all()];
    }
}

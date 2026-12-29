<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\Concerns\HasNewProfileForm;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Http\Layouts\NotesRolePageLayout;
use Domain\TestExtension\Http\Requests\NotesRoleNewRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page a new role is made on; with a profile named in the address, the form starts with what that one holds.
 */
#[TypeScript]
#[PageRequest(NotesRoleNewRequest::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Route('/test-notes/roles/new', 'test-notes.roles.new')]
final class NotesRoleNewPage extends NotesRolePageLayout
{
    use HasNewProfileForm;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return new Some($this->formComponent());
    }

    /**
     * {@inheritDoc}
     */
    protected function createHref(): string
    {
        return route('test-notes.roles.store');
    }

    /**
     * The profile the address names to start from; none without one.
     *
     * @return Option<string>
     */
    protected function startsFrom(): Option
    {
        return Option::fromValue(request()->query('from'));
    }

    /**
     * The words of a role in place of those of a profile.
     *
     * @return array<string, string>
     */
    protected function formWords(): array
    {
        return $this->roleWords();
    }
}

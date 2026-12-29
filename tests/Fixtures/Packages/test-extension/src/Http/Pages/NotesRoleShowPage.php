<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\Concerns\HasProfileForm;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Http\Layouts\NotesRolePageLayout;
use Domain\TestExtension\Http\Requests\NotesRoleShowRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One role, edited in place as a profile is, with a section of the notes below and its own delete.
 */
#[TypeScript]
#[PageRequest(NotesRoleShowRequest::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Route('/test-notes/roles/{role}', 'test-notes.roles.show')]
final class NotesRoleShowPage extends NotesRolePageLayout
{
    use HasProfileForm;

    #[Hidden, FromContainer(NotesRoleShowRequest::class)]
    public NotesRoleShowRequest $request;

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
    protected function formProfileId(): string
    {
        return $this->request->role();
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

    /**
     * The delete of the role.
     *
     * @return list<PageActionData>
     */
    protected function formActions(): array
    {
        $address = route('test-notes.roles.destroy', $this->request->role(), absolute: false);

        return [PageActionData::post(__('test_extension.role.delete'), $address)];
    }

    /**
     * The notes of the role below the form.
     *
     * @return list<PageComponentData>
     */
    protected function formSections(): array
    {
        return [PageComponentData::ofPage(self::class, 'components/notes/RoleNotes')];
    }
}

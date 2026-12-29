<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Http\Requests\NotesRoleDestroyRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Deletes the profile under a role and goes back to the notes.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class DeleteNotesRoleController
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Deletes the role.
     */
    public function __invoke(NotesRoleDestroyRequest $request): RedirectResponse
    {
        $this->profiles->delete($request->role());

        return redirect()->route('test-notes.index');
    }
}

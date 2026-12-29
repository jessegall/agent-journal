<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\TestExtension\Http\Requests\NotesRoleStoreRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the profile under a new role and opens the role's page.
 *
 * @phpstan-import-type NewProfileValues from ProfilesApi
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class CreateNotesRoleController
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Creates the role from what the form sent.
     */
    public function __invoke(NotesRoleStoreRequest $request): RedirectResponse
    {
        /**
         * @var NewProfileValues $posted
         */
        $posted = $request->all();

        $profile = $this->profiles->create($posted);

        return redirect()->route('test-notes.roles.show', $profile->id);
    }
}

<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\TestExtension\Commands\AddNotesProfile\AddNotesProfileCommand;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension creates a profile for agents, from the menu of another profile.
 */
#[TestSubject(AddNotesProfileCommand::class)]
final class AddNotesProfileTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_step_in_the_menu_of_a_profile_creates_one_that_may_use_the_same(): void
    {
        $user = $this->actor();

        $like = $this->profile([
            'model' => 'haiku',
            'effort' => 'low',
            'access' => [
                'folders' => ['docs'],
                'canStartAgents' => true,
            ],
        ]);

        $this->post($this->addressInMenuOf($like->id))->assertSessionHasNoErrors();

        $newId = Profile::query()->offered()->newestNumberFirst()->firstOrFail()->id;
        $created = $this->domain(ProfilesApi::class)->findOrFailById($newId);

        $this->assertNotSame($like->id, $created->id);
        $this->assertSame(__('test_extension.profile.name', ['like' => $like->name]), $created->name);
        $this->assertSame(['haiku', 'low'], [$created->model, $created->effort]);
        $this->assertTrue($created->driver->equals($like->driver));
        $this->assertSame($like->access->toArray(), $created->access->toArray());
        $this->assertSame($user->actorId(), Profile::query()->findOrFail($newId)->actor_id);
    }

    /**
     * Where the step of the extension in the menu of the profile posts to.
     */
    private function addressInMenuOf(string $profileId): string
    {
        $request = new MenuRequest(RecordMenu::KEY, "profile:{$profileId}", $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray();

        return collect($menu['groups'])->firstWhere('key', 'test-notes')['items'][0]['action']['page']['href'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}

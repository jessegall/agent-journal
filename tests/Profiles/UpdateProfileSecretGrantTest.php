<?php

declare(strict_types=1);

namespace Tests\Profiles;

use Domain\Profiles\Http\Controllers\UpdateProfileController;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProfileController::class)]
final class UpdateProfileSecretGrantTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsProfiles;
    use SeedsSecrets;

    public function test_a_save_looks_up_only_the_secrets_it_names_and_takes_those_of_the_user(): void
    {
        $this->actor();
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $profile = $this->profile();
        $foreign = $this->asActor($this->newActor(), fn (): Secret => $this->savedSecret('foreign-value'));

        $this->fullChoiceOfSecrets();

        $owned = $this->savedSecret('owned-value', 'Zoo server');
        $refused = 'access.grants.'.ProfileSecretGrant::KEY.'.1';

        $queries = $this->queriesOn('secrets', fn () => $this->share($profile->id, [$owned->id, $foreign->id])
            ->assertSessionHasErrors($refused));

        $this->assertCount(1, $queries);

        $queries = $this->queriesOn('secrets', fn () => $this->share($profile->id, [$owned->id])
            ->assertSessionHasNoErrors());

        $this->assertCount(1, $queries);

        $access = Profile::query()->findOrFail($profile->id)->access;

        $this->assertSame([$owned->id], $access->chosenOf(ProfileSecretGrant::KEY));

        $page = $this->get(route('profiles.show', $profile->id))->assertOk();
        $grants = array_column($page->inertiaProps('profileOptions.choices.grants'), null, 'key');
        $offered = array_column($grants[ProfileSecretGrant::KEY]['options'], 'label');

        $this->assertCount(Secret::CHOICE_LIMIT + 1, $offered);
        $this->assertContains('Zoo server', $offered);
    }

    /**
     * Shares the secrets with the profile, as its page does.
     *
     * @param  string  $profileId
     * @param  list<string>  $secretIds
     * @return TestResponse<Response>
     */
    private function share(string $profileId, array $secretIds): TestResponse
    {
        return $this->from(route('profiles.show', $profileId))->post(route('profiles.update', $profileId), [
            'access' => ['grants' => [ProfileSecretGrant::KEY => $secretIds]],
        ]);
    }
}

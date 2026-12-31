<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Services;

use App\Engine\Options\None;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Support\UserAccess;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitlabVersionControl::class)]
final class GitlabVersionControlTest extends EngineTestCase
{
    use PlaysGitlab;
    use SeedsIntegrations;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->playGitlab();
    }

    #[TestWith([''])]
    #[TestWith(['gitlab.com'])]
    #[TestWith(['https://GitLab.com/'])]
    public function test_a_key_alone_signs_in_as_whoever_gitlab_says_it_is_of(string $server): void
    {
        $signIn = $this->service()->signIn(self::answers(self::GITLAB_KEY, $server));

        $this->assertSame(self::GITLAB_USER, $signIn->details->username->get());
        $this->assertSame(GitlabVersionControl::HOST, $signIn->details->server->get());
    }

    #[TestWith(['a-wrong-key', '', 'key', 'key'])]
    #[TestWith([self::NARROW_KEY, '', 'key', 'scope'])]
    #[TestWith([self::GITLAB_KEY, 'gitlab', 'server', 'no_address'])]
    #[TestWith([self::GITLAB_KEY, 'git.example.com', 'server', 'no_gitlab'])]
    #[TestWith([self::GITLAB_KEY, 'https://github.com', 'server', 'github'])]
    #[TestWith([self::GITLAB_KEY, 'https://gitlab.com/acme/site', 'server', 'no_address'])]
    public function test_what_is_wrong_stands_at_its_field(
        string $key,
        string $server,
        string $field,
        string $reason,
    ): void {
        try {
            $this->service()->signIn(self::answers($key, $server));
        } catch (SignInRefused $refused) {
            $this->assertSame($field, $refused->field()->get());
            $this->assertSame(__("integrations.gitlab.refused.{$reason}"), $refused->getMessage());

            return;
        }

        $this->fail('It was signed in.');
    }

    #[TestWith(['api', KeyScope::Full])]
    #[TestWith(['read_repository', KeyScope::Read])]
    #[TestWith(['write_repository', KeyScope::Push])]
    public function test_gitlab_says_how_far_a_key_reaches_and_when_it_ends(string $scope, KeyScope $expected): void
    {
        $this->playGitlab($scope);

        $details = $this->service()->detailsOf(GitlabVersionControl::HOST, self::GITLAB_KEY);

        $this->assertSame($expected, $details->scope->get());
        $this->assertSame('2027-03-12', $details->endsOn->get()->toDateString());
    }

    public function test_nothing_is_known_of_a_key_without_an_end_at_a_server_that_names_no_scope(): void
    {
        $this->playGitlab('read_user', endsOn: new None());

        $details = $this->service()->detailsOf(GitlabVersionControl::HOST, self::GITLAB_KEY);

        $this->assertTrue($details->scope->isEmpty());
        $this->assertTrue($details->endsOn->isEmpty());
    }

    public function test_the_projects_of_the_user_are_listed_with_their_groups_and_what_the_user_may_do(): void
    {
        $listed = $this->service()->repositoriesOf($this->permit());

        $this->assertSame(['gitlab.com/ada/Garden', 'gitlab.com/acme/web/site'], array_column($listed, 'fullName'));
        $this->assertSame([true, false], array_column($listed, 'isPrivate'));
        $this->assertSame([true, false], array_column($listed, 'canPush'));
    }

    public function test_a_project_is_made_for_the_user_without_a_first_commit(): void
    {
        $path = $this->service()->createRepository($this->permit(), 'planner', isPrivate: true);

        $this->assertSame('ada/planner', $path);

        Http::assertSent(static fn (Request $sent): bool => $sent->method() === 'POST'
            && $sent['visibility'] === 'private'
            && $sent['initialize_with_readme'] === false);
    }

    public function test_a_name_that_is_not_free_is_refused_at_the_name(): void
    {
        $refusal = RepositoryPublicationRefused::nameTaken(self::TAKEN_PROJECT);

        $this->expectException(RepositoryPublicationRefused::class);
        $this->expectExceptionMessage($refusal->getMessage());

        $this->service()->createRepository($this->permit(), self::TAKEN_PROJECT, isPrivate: true);
    }

    public function test_a_project_goes_to_the_group_of_the_path(): void
    {
        $path = $this->service()->createRepositoryIn($this->permit(), self::GROUP, 'planner', isPrivate: true);

        $this->assertSame('acme/web/planner', $path);

        Http::assertSent(static fn (Request $sent): bool => $sent->method() === 'POST'
            && $sent['namespace_id'] === self::GROUP_ID);
    }

    #[TestWith(['acme/unknown'])]
    #[TestWith([self::READ_GROUP])]
    public function test_a_group_where_the_user_makes_no_projects_is_refused_at_the_group(string $group): void
    {
        try {
            $this->service()->createRepositoryIn($this->permit(), $group, 'planner', isPrivate: true);
        } catch (RepositoryPublicationRefused $refused) {
            $this->assertSame('group', $refused->field()->get());

            return;
        }

        $this->fail('The project was made.');
    }

    /**
     * @return GitlabVersionControl
     */
    private function service(): GitlabVersionControl
    {
        return $this->app->make(GitlabVersionControl::class);
    }

    /**
     * A permit for the key of a user of the journal.
     */
    private function permit(): KeyPermit
    {
        $user = $this->actor();

        return $this->app->make(UserAccess::class)->permitFor($user, $this->gitlabAccount($user));
    }

    /**
     * What the user fills in.
     */
    private static function answers(string $key, string $server): SignInAnswers
    {
        return new SignInAnswers([
            'key' => $key,
            'server' => $server,
        ]);
    }
}

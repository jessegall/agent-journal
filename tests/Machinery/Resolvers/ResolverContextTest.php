<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Actors\ActorReference;
use App\Actors\Exceptions\ActorContextMissing;
use App\Support\Resolver\Authentication;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\ScopeSubjectRefused;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\AuthenticatedUser;
use App\Support\Resolver\Scopes\EntryValue;
use PhpOption\None;
use Tests\Fixtures\ScopeSources\FolderMove;
use Tests\Fixtures\ScopeSources\FolderVersion;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsMachinery(ResolverContext::class)]
final class ResolverContextTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_value_is_read_along_its_path_and_a_missing_word_is_refused(): void
    {
        $context = self::contextOf(['command' => new FolderMove('project-1', new FolderVersion(3))]);

        $this->assertSame(3, $context->value(new EntryValue('command.version.revision')));
        $this->assertThrows(fn () => $context->value(new EntryValue('event.version')), EntryValueRefused::class);
    }

    public function test_the_signed_in_user_is_given_typed_and_an_agent_or_no_one_is_refused(): void
    {
        $ada = $this->journal->createUser('Ada');
        $agent = $this->journal->createAgent('Turing');
        $asAda = self::contextOf(['authentication' => new Authentication(ActorReference::forUser($ada->id))]);
        $asAgent = self::contextOf(['authentication' => new Authentication(ActorReference::forAgent($agent->id))]);

        $this->assertSame($ada->id, new AuthenticatedUser()->resolve($asAda)->id);
        $this->assertThrows(fn () => new AuthenticatedUser()->resolve($asAgent), ScopeSubjectRefused::class);
        $this->assertThrows(fn () => new AuthenticatedUser()->resolve(self::contextOf([])), ActorContextMissing::class);
    }

    /**
     * @param  array<string, object>  $entries
     */
    private static function contextOf(array $entries): ResolverContext
    {
        return new ResolverContext($entries, None::create(), None::create());
    }
}

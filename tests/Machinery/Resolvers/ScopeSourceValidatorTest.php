<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Resolvers\Access\UserResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Authentication;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\ProjectScope;
use App\Support\Resolver\Scopes\ScopeSourceValidator;
use App\Support\Resolver\Scopes\VersionScope;
use Closure;
use Tests\Fixtures\ScopeSourceValidator\FolderMove;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;
use Throwable;

#[TestsMachinery(ScopeSourceValidator::class)]
final class ScopeSourceValidatorTest extends TestCase
{
    private const array COMMAND_ENTRY = ['command' => FolderMove::class, 'authentication' => Authentication::class];

    public function test_paths_of_declared_properties_and_a_resolver_of_a_fitting_model_are_accepted(): void
    {
        $scopes = [
            new ProjectScope(new EntryValue('command.projectId')),
            new VersionScope(new EntryValue('command.version.revision')),
            new AuthenticatedActor(),
            new ActorScope(new UserResolver()),
        ];

        $paths = ScopeSourceValidator::validate($scopes, self::COMMAND_ENTRY);

        $this->assertSame(['command.projectId', 'command.version.revision', 'authentication.actor'], $paths);
    }

    public function test_a_renamed_nested_property_is_refused_at_its_first_unknown_word(): void
    {
        $scopes = [new VersionScope(new EntryValue('command.version.number'))];

        $this->assertThrows(
            fn () => ScopeSourceValidator::validate($scopes, self::COMMAND_ENTRY),
            self::refusedAs(EntryValueRefused::unknownWord('command.version.number', 'number')),
        );
    }

    public function test_a_command_value_on_an_entry_with_no_command_is_refused(): void
    {
        $scopes = [new ProjectScope(new EntryValue('command.projectId'))];

        $this->assertThrows(
            fn () => ScopeSourceValidator::validate($scopes, ['page' => FolderMove::class]),
            self::refusedAs(EntryValueRefused::unknownWord('command.projectId', 'command')),
        );
    }

    public function test_a_resolver_of_a_model_the_scope_cannot_take_a_value_from_is_refused(): void
    {
        $scopes = [new ActorScope(new ProjectResolver())];

        $this->assertThrows(
            fn () => ScopeSourceValidator::validate($scopes, self::COMMAND_ENTRY),
            self::refusedAs(EntryValueRefused::sourceOfOtherSubject(ActorScope::class, ProjectResolver::class)),
        );
    }

    /**
     * @return Closure(Throwable): bool
     */
    private static function refusedAs(EntryValueRefused $expected): Closure
    {
        return fn (Throwable $failure): bool => $failure instanceof EntryValueRefused
            && $failure->getMessage() === $expected->getMessage();
    }
}

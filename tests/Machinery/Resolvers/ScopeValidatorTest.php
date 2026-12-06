<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Exceptions\ScopeRefused;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\ProjectScope;
use App\Support\Resolver\Scopes\ProjectTargetScope;
use App\Support\Resolver\Scopes\ScopeValidator;
use App\Support\Resolver\Scopes\StatusScope;
use Tests\Fixtures\ScopeValidator\FolderRecordReader;
use Tests\Fixtures\ScopeValidator\FolderStatus;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(ScopeValidator::class)]
final class ScopeValidatorTest extends TestCase
{
    public function test_a_named_scope_by_class_name_and_a_scope_object_the_target_supports_are_made_and_kept(): void
    {
        $inline = new ProjectScope(new EntryValue('page.project'));
        $status = new StatusScope(FolderStatus::Removed);

        $checked = ScopeValidator::validate(FolderRecordReader::class, [ProjectTargetScope::class, $inline, $status]);

        $this->assertInstanceOf(ProjectTargetScope::class, $checked[0]);
        $this->assertSame([$inline, $status], [$checked[1], $checked[2]]);
    }

    public function test_a_scope_whose_predicate_the_model_does_not_declare_is_refused(): void
    {
        $this->assertThrows(
            fn () => ScopeValidator::validate(FolderRecordReader::class, [AuthenticatedActor::class]),
            ScopeRefused::class,
        );
    }

    public function test_a_scope_that_takes_arguments_is_refused_by_its_class_name(): void
    {
        $this->assertThrows(
            fn () => ScopeValidator::validate(FolderRecordReader::class, [ProjectScope::class]),
            ScopeRefused::class,
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Support\Resolver\Exceptions\ScopeRefused;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\ProjectScope;
use App\Support\Resolver\Scopes\ProjectTargetScope;
use App\Support\Resolver\Scopes\ScopeCatalogue;
use App\Support\Resolver\Scopes\StatusScope;
use Tests\Fixtures\ScopeCatalogue\FolderStatus;
use Tests\Fixtures\ScopeCatalogue\FolderSubject;
use Tests\Fixtures\ScopeCatalogue\TaskStatus;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(ScopeCatalogue::class)]
final class ScopeCatalogueTest extends TestCase
{
    public function test_a_named_scope_by_class_name_and_a_scope_object_the_subject_supports_are_made_and_kept(): void
    {
        $inline = new ProjectScope(new EntryValue('page.project'));
        $status = new StatusScope(FolderStatus::Removed);

        $checked = ScopeCatalogue::checked(FolderSubject::class, [ProjectTargetScope::class, $inline, $status]);

        $this->assertInstanceOf(ProjectTargetScope::class, $checked[0]);
        $this->assertSame([$inline, $status], [$checked[1], $checked[2]]);
    }

    public function test_a_scope_whose_contract_the_subject_does_not_implement_is_refused(): void
    {
        $this->assertThrows(
            fn () => ScopeCatalogue::checked(FolderSubject::class, [AuthenticatedActor::class]),
            ScopeRefused::class,
        );
    }

    public function test_a_scope_that_takes_arguments_is_refused_by_its_class_name(): void
    {
        $this->assertThrows(
            fn () => ScopeCatalogue::checked(FolderSubject::class, [ProjectScope::class]),
            ScopeRefused::class,
        );
    }

    public function test_a_status_of_another_subject_is_refused(): void
    {
        $this->assertThrows(
            fn () => ScopeCatalogue::checked(FolderSubject::class, [new StatusScope(TaskStatus::Open)]),
            ScopeRefused::class,
        );
    }
}

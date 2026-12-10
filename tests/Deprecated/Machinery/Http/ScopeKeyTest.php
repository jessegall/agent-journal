<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Http;

use App\Deprecated\Http\ScopeKey;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A field's once key holds while its scope and revision hold, and changes when the viewer, its authority, the build,
 * the selected project or the field's revision changes, so the browser is sent the value again.
 */
#[TestsMachinery(ScopeKey::class)]
final class ScopeKeyTest extends TestCase
{
    private const array SCOPE = ['journal.test', 'build-1', 'user:1', 'OwnerAuthority', 'all'];

    /**
     * Each changed scope entry by its position: the build, the viewer, its authority and the selected project.
     */
    private const array CHANGES = [1 => 'build-2', 2 => 'user:2', 3 => 'InboxMemberAuthority', 4 => 'project-7'];

    public function test_the_same_scope_and_revision_give_the_same_key(): void
    {
        $key = new ScopeKey(self::SCOPE);

        $this->assertSame($key->for('drivers', ['a', 'b']), new ScopeKey(self::SCOPE)->for('drivers', ['a', 'b']));
        $this->assertStringStartsWith('drivers:', $key->for('drivers', ['a', 'b']));
    }

    public function test_another_viewer_authority_build_or_project_rotates_the_key(): void
    {
        $key = new ScopeKey(self::SCOPE)->for('installation', 'v1');

        foreach (self::CHANGES as $position => $changed) {
            $scope = self::SCOPE;
            $scope[$position] = $changed;

            $this->assertNotSame($key, new ScopeKey($scope)->for('installation', 'v1'));
        }
    }

    public function test_a_new_revision_or_another_field_rotates_the_key(): void
    {
        $key = new ScopeKey(self::SCOPE);

        $this->assertNotSame($key->for('language', 'digest-1'), $key->for('language', 'digest-2'));
        $this->assertNotSame($key->for('language', 'digest-1'), $key->for('drivers', 'digest-1'));
    }
}

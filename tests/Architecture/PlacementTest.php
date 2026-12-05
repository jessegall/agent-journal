<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolCheck;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A free class (Data, Support helpers, exceptions, repositories, queries) lives in the subject that uses it when one subject alone
 * does, and a Laravel Data support class several subjects use lives in App\\Data\\<Kind>; placement.php --list prints the moves.
 */
final class PlacementTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It parses every class of app in a PHP process of its own.')]
    public function test_every_free_class_lives_where_its_users_meet(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/placement.php']);

        $this->assertNoResults(trim($check->output()), 'Move each with php tools/refactoring/placement.php --list: ');
    }

    public function test_a_value_one_other_subject_alone_uses_is_named_with_its_home(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/placement.php', '--list', 'tests/Fixtures/Placement']);

        $moveLine = implode(' ', ['App\\Processes\\Data\\RunLimit', 'App\\Agents\\Data\\RunLimit']);

        $this->assertStringContainsString($moveLine, $check->output());
    }

    public function test_a_value_outside_its_type_folder_and_an_event_only_another_subject_uses_are_moved(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/placement.php', '--list', 'tests/Fixtures/Placement']);

        $valueMove = implode(' ', ['App\\Agents\\Hooks\\HookPayload', 'App\\Agents\\Hooks\\Dtos\\HookPayload']);
        $eventMove = implode(' ', ['App\\Processes\\Events\\ProposalApproved', 'App\\Shell\\Events\\ProposalApproved']);

        $this->assertStringContainsString($valueMove, $check->output());
        $this->assertStringContainsString($eventMove, $check->output());
    }

    public function test_a_laravel_data_support_class_several_subjects_use_moves_to_its_data_folder(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/placement.php', '--list', 'tests/Fixtures/Placement']);

        $castMove = implode(' ', ['App\\Agents\\Casts\\TrimmedCast', 'App\\Data\\Casts\\TrimmedCast']);

        $this->assertStringContainsString($castMove, $check->output());
    }

    public function test_related_loose_classes_in_a_domain_share_a_named_folder(): void
    {
        $moves = ToolCheck::run([
            PHP_BINARY, 'tools/refactoring/placement.php', '--groups', '--list', 'tests/Fixtures/Placement',
        ]);

        $this->assertSame(
            array_map(
                fn (string $class) => "Domain\\Library\\Support\\{$class} "
                    ."Domain\\Library\\Support\\Reflection\\{$class} # related loose classes",
                ['ReflectedProperty', 'ReflectionCatalogue', 'Reflector', 'ReflectorNegation'],
            ),
            explode("\n", trim($moves->output())),
        );
    }

    public function test_two_words_with_a_plural_sibling_produce_moves_for_every_class(): void
    {
        $moves = ToolCheck::run([
            PHP_BINARY, 'tools/refactoring/placement.php', '--nested', '--list', 'tests/Fixtures/Placement',
        ]);

        $this->assertSame(
            array_map(
                fn (string $class) => "App\\Agents\\StateEvents\\{$class} App\\Agents\\States\\Events\\{$class}"
                    .' # nest app/Agents/StateEvents in app/Agents/States/Events',
                ['StateEventOrigin', 'Support\\StateEventPayload'],
            ),
            explode("\n", trim($moves->output())),
        );
    }
}

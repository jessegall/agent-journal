<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\Placement;
use Tests\Architecture\Validators\PlacementValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A free class (Data, Support classes, exceptions, repositories, queries) lives in the subject that uses it when one subject alone
 * does, and a Laravel Data support class several subjects use lives in App\\Data\\<Kind>; php tools/refactor place-classes prints the moves.
 */
final class LocationTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/Placement';

    #[TimeLimit(seconds: 20, reason: 'A cold scan cache parses every class of app and the domains.')]
    public function test_every_free_class_lives_where_its_users_meet(): void
    {
        $faults = $this->locationOutput(base_path());

        $this->assertNoResults($faults, 'Move them all with php tools/refactor place-classes --apply: ');
    }

    public function test_a_value_one_other_subject_alone_uses_is_named_with_its_home(): void
    {
        $output = $this->locationOutput(base_path(self::FIXTURE), '--list');

        $moveLine = implode(' ', ['App\\Processes\\Data\\RunLimit', 'App\\Agents\\Data\\RunLimit']);

        $this->assertStringContainsString($moveLine, $output);
    }

    public function test_a_value_outside_its_type_folder_and_an_event_only_another_subject_uses_are_moved(): void
    {
        $output = $this->locationOutput(base_path(self::FIXTURE), '--list');

        $valueMove = implode(' ', ['App\\Agents\\Hooks\\HookPayload', 'App\\Agents\\Hooks\\Dtos\\HookPayload']);
        $eventMove = implode(' ', ['App\\Processes\\Events\\ProposalApproved', 'App\\Shell\\Events\\ProposalApproved']);

        $this->assertStringContainsString($valueMove, $output);
        $this->assertStringContainsString($eventMove, $output);
    }

    public function test_a_laravel_data_support_class_several_subjects_use_moves_to_its_data_folder(): void
    {
        $output = $this->locationOutput(base_path(self::FIXTURE), '--list');

        $castMove = implode(' ', ['App\\Agents\\Casts\\TrimmedCast', 'App\\Data\\Casts\\TrimmedCast']);

        $this->assertStringContainsString($castMove, $output);
    }

    public function test_related_loose_classes_in_a_domain_share_a_named_folder(): void
    {
        $moves = $this->locationOutput(base_path(self::FIXTURE), '--groups', '--list');

        $expected = array_map(
            fn (string $class) => "Domain\\LooseSupport\\Support\\{$class} "
                ."Domain\\LooseSupport\\Support\\Reflection\\{$class} # related loose classes",
            ['ReflectedProperty', 'ReflectionCatalogue', 'Reflector', 'ReflectorNegation'],
        );
        $actual = explode("\n", $moves);
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_two_words_with_a_plural_sibling_produce_moves_for_every_class(): void
    {
        $moves = $this->locationOutput(base_path(self::FIXTURE), '--nested', '--list');

        $expected = array_map(
            fn (string $class) => "App\\Agents\\StateEvents\\{$class} App\\Agents\\States\\Events\\{$class}"
                .' # nest app/Agents/StateEvents in app/Agents/States/Events',
            ['StateEventOrigin', 'Support\\StateEventPayload'],
        );
        $actual = explode("\n", $moves);
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    /**
     * What Placement lists for the project at the root, from each file's facts read through ScanCache.
     */
    private function locationOutput(string $root, string ...$modes): string
    {
        $codeRoots = array_map(fn (string $folder) => substr($folder, strlen(base_path()) + 1), Placement::placementCodeRoots($root));
        $factsByFile = self::validatorFindings(PlacementValidator::class, $codeRoots);
        $facts = [];

        foreach ($factsByFile as $path => [$fileFacts]) {
            $facts[base_path($path)] = $fileFacts;
        }

        $result = Placement::placementLines($facts, $root, array_values($modes));

        return implode("\n", $result['lines']);
    }
}

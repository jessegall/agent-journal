<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\NamespaceExports;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\ProjectRoots;
use Tests\Architecture\Support\PublicContracts;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Fixtures\PublicContracts\Plans\Api\PlanCard;
use Tests\Fixtures\PublicContracts\Plans\Api\PlanData;
use Tests\Fixtures\PublicContracts\Plans\Api\PlanStatus;
use Tests\Fixtures\PublicContracts\Plans\Api\PlanSummary;
use Tests\Fixtures\PublicContracts\Plans\Contracts\PlanResolver;
use Tests\Fixtures\PublicContracts\Plans\Models\Plan;
use Tests\Fixtures\PublicContracts\Plans\PlanMissing;
use Tests\Fixtures\PublicContracts\Plans\PlanService;
use Tests\Fixtures\PublicContracts\Plans\TaskItem;
use Tests\Fixtures\PublicContracts\Tasks\Api\TaskRecord;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class PublicContractRulesTest extends TestCase
{
    public function test_an_interface_an_enum_and_a_data_value_showing_only_public_types_pass(): void
    {
        $this->assertSame([], $this->violationsOf([PlanResolver::class, PlanData::class, PlanStatus::class]));
    }

    public function test_a_private_type_reached_through_an_export_fails_at_the_member_that_shows_it(): void
    {
        $this->assertSame(
            [[ViolationType::PrivateTypeInSignature, TaskItem::class, 'PlanCard::__construct()', 'Plans']],
            $this->violationsOf([PlanCard::class]),
        );
    }

    public function test_another_owners_exported_value_can_be_shown(): void
    {
        $this->assertSame([], $this->violationsOf([PlanSummary::class]));
    }

    public function test_a_model_a_service_and_an_exception_outside_exceptions_cannot_be_exported(): void
    {
        $this->assertSame([
            [ViolationType::RefusedCategory, Plan::class],
            [ViolationType::RefusedCategory, PlanService::class],
            [ViolationType::RefusedCategory, PlanMissing::class],
            [ViolationType::RefusedCategory, 'Tests\Fixtures\PublicContracts\Plans\Gone'],
        ], $this->violationsOf(
            [Plan::class, PlanService::class, PlanMissing::class, 'Tests\Fixtures\PublicContracts\Plans\Gone'],
        ));
    }

    /**
     * @param  list<string>  $planExports  exported as values, where each refusal is judged; one may name no class
     * @return list<list<string|ViolationType>>
     */
    private function violationsOf(array $planExports): array
    {
        $owners = [
            PublicOwner::core(NamespaceExports::everythingIn('App')),
            new PublicOwner(
                'Plans',
                'Tests\Fixtures\PublicContracts\Plans',
                // @phpstan-ignore argument.type (a name that does not exist is one of the cases judged)
                NamespaceExports::make()->values(...$planExports)->build(),
            ),
            new PublicOwner(
                'Tasks',
                'Tests\Fixtures\PublicContracts\Tasks',
                NamespaceExports::make()->values(TaskRecord::class)->build(),
            ),
        ];
        $roots = ProjectRoots::fromComposer(dirname(__DIR__, 2).'/composer.json');

        return array_values(array_map(
            fn (Violation $violation) => self::describe($violation),
            array_filter(
                new PublicContracts($owners, $roots)->violations(),
                fn (Violation $violation) => $violation->usingDomain === 'Plans',
            ),
        ));
    }

    /**
     * What a fixture compares of a violation: its type and subject, and for a private type the member that shows it
     * and the type's owner.
     *
     * @return list<string|ViolationType>
     */
    private static function describe(Violation $violation): array
    {
        if ($violation->type !== ViolationType::PrivateTypeInSignature) {
            return [$violation->type, $violation->subject];
        }

        return [$violation->type, $violation->subject, $violation->detail, $violation->owner];
    }
}

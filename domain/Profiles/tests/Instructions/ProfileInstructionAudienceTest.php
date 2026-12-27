<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Instructions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Instructions\Commands\DraftUserInstruction\DraftUserInstructionCommand;
use Domain\Instructions\InstructionsDomain;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Domain\Profiles\Instructions\ProfileInstructionAudience;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Proves which profiles receive an instruction from its details page.
 */
#[RequiresOptionalDomain(InstructionsDomain::class)]
#[TestSubject(ProfileInstructionAudience::class)]
final class ProfileInstructionAudienceTest extends EngineTestCase
{
    use SeedsInstructions;
    use SeedsProfiles;

    public function test_a_user_instruction_is_left_out_for_one_profile(): void
    {
        $instruction = $this->instruction();
        $this->profile();

        $href = route('instructions.details', $instruction->id);
        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.2.type', 'heading')
            ->where('details.3.value', '1'));

        $this->from($href)->post($page->inertiaProps('details.3.saveHref'), ['isGiven' => '0']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page->where('details.3.value', '0'));
    }

    public function test_a_draft_already_says_whom_it_is_for(): void
    {
        $this->actor();
        $this->profile();

        $draft = $this->dispatch(new DraftUserInstructionCommand());

        $this->get(route('instructions.details', $draft->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.2.type', 'heading')
            ->where('details.3.value', '1'));
    }

    public function test_a_built_in_instruction_is_left_out_for_one_profile(): void
    {
        $this->actor();
        $this->profile();

        $href = route('instructions.built-in.details', 'access');
        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.1.type', 'heading')
            ->where('details.2.value', '1'));

        $this->from($href)->post($page->inertiaProps('details.2.saveHref'), ['isGiven' => '0']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page->where('details.2.value', '0'));
    }
}

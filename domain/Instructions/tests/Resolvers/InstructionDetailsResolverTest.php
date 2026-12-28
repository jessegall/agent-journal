<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Resolvers;

use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Http\Resolvers\InstructionDetailsResolver;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionDetailsResolver::class)]
final class InstructionDetailsResolverTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_the_choice_names_the_other_instructions_and_reads_their_titles_in_one_query(): void
    {
        $this->actor();

        $named = $this->written('Tone', 'Answer in short sentences.');
        $unnamed = $this->written('', "# Write tests\n\nFor each change.");
        $last = $this->written('Last', 'Read this at the end.');

        $queries = $this->queriesOn('user_instructions', fn () => $this->get(route('instructions.details', $last))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('details.1.name', 'previousId')
                ->where('details.1.value', $unnamed)
                ->where('details.1.choices', [
                    '0' => __('instructions.editor.built_in'),
                    $named => 'Tone',
                    $unnamed => 'Write tests',
                ])));

        $choiceReads = array_filter($queries, static fn (string $sql): bool => str_contains($sql, 'left(body, ?)'));

        $this->assertCount(1, $choiceReads);
    }

    /**
     * The id of a new instruction with the name and the text.
     */
    private function written(string $name, string $body): string
    {
        return $this->dispatch(
            new CreateUserInstructionCommand(CreateUserInstructionData::new($name, $body)),
        )->id;
    }
}

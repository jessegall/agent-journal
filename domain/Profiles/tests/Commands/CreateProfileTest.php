<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Drivers\Claude;
use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateProfileCommand::class)]
final class CreateProfileTest extends EngineTestCase
{
    public function test_a_profile_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    'Worker',
                    new ClaudeAccountProvider(),
                    'sonnet',
                    'Write the code the task asks for.',
                ),
            ),
        );

        $second = $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    'Worker',
                    new ClaudeAccountProvider(),
                    'sonnet',
                    'Write the code the task asks for.',
                ),
            ),
        );

        $this->assertSame('Worker', $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ProfileCreated::class, fn (ProfileCreated $event) => $event->number === $second->number);
    }

    public function test_a_profile_has_a_choice_for_every_driver_of_the_same_strength(): void
    {
        $this->actor();

        $profile = $this->dispatch(new CreateProfileCommand(
            CreateProfileData::new('Worker', new ClaudeAccountProvider(), 'opus', 'Work.', 'max'),
        ));

        $this->assertSame([
            ['driver' => 'claude', 'model' => 'opus', 'effort' => 'max'],
            ['driver' => 'codex', 'model' => Codex\Model::Sol->value, 'effort' => 'max'],
        ], array_map(static fn ($choice): array => $choice->toArray(), $profile->choices));
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateProfileCommand(
            CreateProfileData::new('  ', new ClaudeAccountProvider(), 'sonnet', 'Write the code the task asks for.'),
        )), ValidationException::class);

        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_a_profile_without_an_effort_takes_the_first_of_its_driver(): void
    {
        $this->actor();

        $values = [
            'name' => 'Worker',
            'driver' => 'codex',
            'model' => Codex\Model::Luna->value,
            'brief' => '',
        ];

        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::validateAndCreate($values)));

        $this->assertSame(Codex\Effort::Medium->value, $profile->effort);
    }

    public function test_a_model_and_an_effort_of_a_different_driver_are_refused(): void
    {
        $this->actor();

        $values = [
            'name' => 'Worker',
            'driver' => 'claude',
            'model' => Claude\Model::Sonnet->value,
            'brief' => '',
        ];

        $mistakes = [
            'model' => Codex\Model::Luna->value,
            'effort' => Codex\Effort::Ultra->value,
        ];

        foreach ($mistakes as $field => $value) {
            $data = CreateProfileData::validateAndCreate([
                ...$values,
                $field => $value,
            ]);

            try {
                $this->dispatch(new CreateProfileCommand($data));

                $this->fail($field);
            } catch (DomainRefusal $refusal) {
                $this->assertSame($field, $refusal->field()->getOrElse(null));
            }
        }

        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_a_folder_outside_the_project_is_refused(): void
    {
        $this->actor();

        foreach (['/etc', 'docs/../../other'] as $folder) {
            $access = ProfileAccessData::from(['folders' => [$folder]]);

            $this->assertThrows(
                static fn () => CreateProfileData::new(
                    'Worker',
                    new ClaudeAccountProvider(),
                    'sonnet',
                    '',
                    access: $access,
                ),
                ValidationException::class,
            );
        }
    }

    public function test_a_requirement_is_one_command_and_no_two_share_a_name(): void
    {
        $this->actor();

        foreach ([
            'npm test && npm run lint',
            'npm test | tail -5',
            "npm test\nnpm run lint",
            'npm test;',
            '',
        ] as $command) {
            $this->assertThrows(fn () => $this->createWithRequirements([[
                'name' => 'Tests',
                'command' => $command,
            ]]), ValidationException::class);
        }

        $requirement = [
            'name' => 'Tests',
            'command' => 'npm test',
        ];

        $this->assertThrows(fn () => $this->createWithRequirements([
            $requirement,
            $requirement,
        ]), ValidationException::class);

        $profile = $this->createWithRequirements([[
            'name' => 'Words',
            'command' => 'grep -c "a|b && c" notes.md',
        ]]);

        $this->assertSame('Words', $profile->requirements[0]->name);
    }

    /**
     * A new profile with the requirements.
     *
     * @param  list<array<string, string>>  $requirements
     * @return ProfileResource
     */
    private function createWithRequirements(array $requirements): ProfileResource
    {
        $data = CreateProfileData::new(
            'Worker',
            new ClaudeAccountProvider(),
            'sonnet',
            '',
            requirements: $requirements,
        );

        return $this->dispatch(new CreateProfileCommand($data));
    }
}

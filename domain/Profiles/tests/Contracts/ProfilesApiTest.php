<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Contracts;

use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionParameter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfilesApi::class)]
final class ProfilesApiTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, class-string}>
     */
    public static function shapes(): array
    {
        return [
            'a new profile' => ['NewProfileValues', CreateProfileData::class],
            'a change' => ['ProfileChanges', UpdateProfileData::class],
        ];
    }

    #[DataProvider('shapes')]
    public function test_the_contract_names_every_value_of_its_data(string $shape, string $data): void
    {
        $comment = (string) new ReflectionClass(ProfilesApi::class)->getDocComment();
        $body = Str::before(Str::after($comment, "@phpstan-type {$shape} array{"), "\n * }");
        $named = Str::matchAll('/^ \*\s+(\w+)\??:/m', $body)->all();
        $parameters = new ReflectionClass($data)->getConstructor()->getParameters();
        $taken = array_map(static fn (ReflectionParameter $parameter): string => $parameter->name, $parameters);

        $this->assertEqualsCanonicalizing($taken, $named);
    }

    public function test_a_text_a_form_left_empty_is_a_blank_one(): void
    {
        $this->actingOwner();

        $profiles = $this->app->make(ProfilesApi::class);

        $profile = $profiles->create([
            'name' => 'Reader',
            'driver' => 'claude',
            'model' => 'haiku',
            'brief' => null,
            'description' => null,
        ]);

        $this->assertDatabaseHas('profiles', [
            'id' => $profile->id,
            'brief' => '',
            'description' => null,
        ]);

        $profiles->update($profile->id, ['description' => 'Reads']);

        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'description' => 'Reads']);

        $profiles->update($profile->id, ['description' => null]);

        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'description' => null]);
    }
}

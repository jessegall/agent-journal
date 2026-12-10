<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Settings;

use App\Deprecated\Settings\Data\BooleanValueData;
use App\Deprecated\Settings\Data\DecimalConstraintsData;
use App\Deprecated\Settings\Data\DecimalValueData;
use App\Deprecated\Settings\Data\IntegerChoiceConstraintsData;
use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\InvalidValueData;
use App\Deprecated\Settings\Data\PlainGroupAvailabilityData;
use App\Deprecated\Settings\Data\SettingIdentityData;
use App\Deprecated\Settings\Data\SettingsCatalogueData;
use App\Deprecated\Settings\Data\ToggleGroupAvailabilityData;
use App\Deprecated\Settings\Enums\GroupAvailability;
use App\Deprecated\Settings\Enums\SettingAvailability;
use App\Deprecated\Settings\Enums\SettingSource;
use App\Deprecated\Settings\Enums\SettingType;
use App\Engine\Reflection\Enums\TypeShape;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\TestCase;

/**
 * The catalogue's Data keep honest types on the wire: booleans stay booleans, decimals are text, whole-number choices
 * are numbers, each driver type names its type, an absent value is left out, and no property is an untyped bag.
 */
final class SettingsCatalogueDataTest extends TestCase
{
    public function test_a_catalogue_keeps_every_value_its_type_on_the_wire(): void
    {
        $catalogue = SettingsCatalogueData::from([
            'owner' => 'Reviews',
            'title' => 'Settings',
            'revision' => 3,
            'groups' => [
                [
                    'identity' => $this->identity('review'),
                    'label' => 'Review',
                    'availability' => ToggleGroupAvailabilityData::from(
                        ['state' => GroupAvailability::Disabled, 'isDefaultEnabled' => true],
                    ),
                    'settings' => [
                        [
                            'identity' => $this->identity('notify_owner'),
                            'label' => 'Notify the owner',
                            'type' => SettingType::Boolean,
                            'source' => SettingSource::Override,
                            'availability' => SettingAvailability::GroupDisabled,
                            'default' => BooleanValueData::from(['value' => true]),
                            'configured' => BooleanValueData::from(['value' => false]),
                        ],
                        [
                            'identity' => $this->identity('weight'),
                            'label' => 'Weight',
                            'type' => SettingType::Decimal,
                            'source' => SettingSource::Override,
                            'availability' => SettingAvailability::GroupDisabled,
                            'default' => DecimalValueData::from(['value' => '0.50']),
                            'constraints' => DecimalConstraintsData::from(
                                ['precision' => 5, 'scale' => 2],
                            ),
                            'configured' => InvalidValueData::from([]),
                        ],
                    ],
                ],
                [
                    'identity' => $this->identity('general'),
                    'label' => 'General',
                    'availability' => PlainGroupAvailabilityData::from([]),
                    'settings' => [
                        [
                            'identity' => $this->identity('priority'),
                            'label' => 'Priority',
                            'type' => SettingType::Choice,
                            'source' => SettingSource::Default,
                            'availability' => SettingAvailability::Available,
                            'default' => IntegerChoiceValueData::from(['value' => 0]),
                            'constraints' => IntegerChoiceConstraintsData::from(
                                [
                                    'options' => [
                                        ['value' => 0, 'label' => 'Normal'],
                                    ],
                                ],
                            ),
                        ],
                    ],
                ],
            ],
        ])->toArray();

        $review = $catalogue['groups'][0];
        $this->assertSame(['state' => 'disabled', 'isDefaultEnabled' => true], $review['availability']);
        $this->assertSame(['value' => false, 'type' => 'boolean'], $review['settings'][0]['configured']);
        $this->assertSame(['value' => '0.50', 'type' => 'decimal'], $review['settings'][1]['default']);
        $this->assertSame(['type' => 'invalid'], $review['settings'][1]['configured']);
        $this->assertSame(['precision' => 5, 'scale' => 2, 'type' => 'decimal'], $review['settings'][1]['constraints']);

        $priority = $catalogue['groups'][1]['settings'][0];
        $this->assertSame(['state' => 'always'], $catalogue['groups'][1]['availability']);
        $this->assertSame(['value' => 0, 'type' => 'integerChoice'], $priority['default']);
        $this->assertSame([['value' => 0, 'label' => 'Normal']], $priority['constraints']['options']);
        $this->assertArrayNotHasKey('configured', $priority);
        $this->assertSame(
            ['owner' => 'Reviews', 'key' => 'priority', 'canonicalKey' => 'Reviews.priority'],
            $priority['identity'],
        );
    }

    public function test_no_catalogue_property_is_mixed_or_an_untyped_array(): void
    {
        foreach (DomainFileReader::in([app_path('Settings/Data')]) as $file) {
            $class = Reflector::of('App\\Settings\\Data\\'.basename($file, '.php'));
            $this->assertTrue($class->isFinal(), $class->name());

            $declaredProperties = array_filter(
                $class->properties(),
                fn (ReflectedProperty $property) => $property->declaringClass() === $class,
            );

            foreach ($declaredProperties as $property) {
                $names = self::typeNamesOf($property->type());

                $this->assertNotContains('mixed', $names, "{$class->name()}::\${$property->name()}");
                $this->assertTrue($property->isReadOnly(), "{$class->name()}::\${$property->name()}");

                if ($names === ['array']) {
                    $condition = $property->hasAttribute(DataCollectionOf::class);
                    $this->assertTrue(
                        $condition,
                        "{$class->name()}::\${$property->name()}",
                    );
                }
            }
        }
    }

    private function identity(string $key): SettingIdentityData
    {
        return SettingIdentityData::from(['owner' => 'Reviews', 'key' => $key, 'canonicalKey' => "Reviews.{$key}"]);
    }

    /**
     * The names of the types a property declares; an undeclared or intersection type reads as mixed.
     *
     * @param  Option<DeclaredType>  $declared
     * @return list<string>
     */
    private static function typeNamesOf(Option $declared): array
    {
        if ($declared->isEmpty()) {
            return ['mixed'];
        }

        $type = $declared->get();

        return match ($type->shape) {
            TypeShape::Union => array_map(fn (DeclaredType $named) => $named->name(), $type->members),
            TypeShape::Named => [$type->name()],
            TypeShape::Intersection => ['mixed'],
        };
    }
}

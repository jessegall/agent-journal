<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Settings;

use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Dtos\Choice;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Exceptions\SettingStorageInvalid;
use App\Deprecated\Settings\Exceptions\SettingValueInvalid;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\Storage\EncodedValue;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\Domains\Reviews\Enums\ReviewLevel;
use Tests\Fixtures\Domains\Reviews\Enums\ReviewMode;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Deprecated\TestCase;

/**
 * Every setting type is stored and read back exactly, a stored value of another type or outside the declaration is
 * refused when read, and a value the declaration does not accept is refused before it is stored.
 */
final class SettingCodecTest extends TestCase
{
    private SettingCodec $codec;

    private ReviewSetting $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->codec = new SettingCodec();
        $this->settings = new ReviewSetting();
    }

    public function test_every_type_round_trips_its_default_and_a_bound_value(): void
    {
        $settings = $this->settings;

        foreach (['Reviews', ' spaced ', str_repeat('é', 10)] as $text) {
            $encodeString = $this->codec->encodeString('Reviews', $settings->title, $text);
            $actual = $settings->title->valueDecodedBy(
                $this->codec,
                'Reviews',
                $encodeString,
            );
            $this->assertSame(
                $text,
                $actual,
            );
        }

        foreach ([true, false] as $flag) {
            $valueDecodedBy = $settings->notifyOwner->valueDecodedBy($this->codec, 'Reviews', $this->codec->encodeBoolean($flag));
            $this->assertSame(
                $flag,
                $valueDecodedBy,
            );
        }

        foreach ([3, 0, 10] as $number) {
            $this->assertSame(
                $number,
                $settings->retryLimit->valueDecodedBy(
                    $this->codec,
                    'Reviews',
                    $this->codec->encodeInteger('Reviews', $settings->retryLimit, $number),
                ),
            );
        }

        foreach (['0.50', '999.99', '1'] as $text) {
            $encodeDecimal = $this->codec->encodeDecimal('Reviews', $settings->weight, Decimal::parse($text));
            $decoded = $settings->weight->valueDecodedBy(
                $this->codec,
                'Reviews',
                $encodeDecimal,
            );
            $this->assertInstanceOf(Decimal::class, $decoded);
            $this->assertSame(Decimal::parse($text)->toScale(2)->text, $decoded->text);
        }

        foreach (['short', 'long'] as $style) {
            $this->assertSame(
                $style,
                $settings->summaryStyle->valueDecodedBy(
                    $this->codec,
                    'Reviews',
                    $this->codec->encodeOption('Reviews', $settings->summaryStyle, $style),
                ),
            );
        }

        foreach ([0, 1] as $priority) {
            $this->assertSame(
                $priority,
                $settings->priority->valueDecodedBy(
                    $this->codec,
                    'Reviews',
                    $this->codec->encodeOption('Reviews', $settings->priority, $priority),
                ),
            );
        }

        foreach (ReviewMode::cases() as $mode) {
            $this->assertSame(
                $mode,
                $settings->reviewMode->valueDecodedBy(
                    $this->codec,
                    'Reviews',
                    $this->codec->encodeOption('Reviews', $settings->reviewMode, $mode->value),
                ),
            );
        }

        foreach (ReviewLevel::cases() as $level) {
            $this->assertSame(
                $level,
                $settings->reviewLevel->valueDecodedBy(
                    $this->codec,
                    'Reviews',
                    $this->codec->encodeOption('Reviews', $settings->reviewLevel, $level->value),
                ),
            );
        }
    }

    public function test_text_choices_keep_their_exact_text(): void
    {
        $setting = ChoiceSetting::make(
            'code',
            'Code',
            '01',
            [Choice::make('01', 'Zero one'), Choice::make('1', 'One')],
        );

        $actual = $setting->valueDecodedBy($this->codec, 'Reviews', $this->codec->encodeOption('Reviews', $setting, '01'));
        $this->assertSame(
            '01',
            $actual,
        );
        $valueDecodedBy = $setting->valueDecodedBy($this->codec, 'Reviews', $this->codec->encodeOption('Reviews', $setting, '1'));
        $this->assertSame(
            '1',
            $valueDecodedBy,
        );
    }

    public function test_an_int_backed_enum_is_stored_as_its_number_and_read_as_its_case(): void
    {
        $condition = EncodedValue::of(2)->equals(
            $this->codec->encodeOption('Reviews', $this->settings->reviewLevel, ReviewLevel::SecondPass->value),
        );
        $this->assertTrue(
            $condition,
        );
        $actual = $this->settings->reviewLevel->valueDecodedBy($this->codec, 'Reviews', EncodedValue::of(2));
        $this->assertSame(
            ReviewLevel::SecondPass,
            $actual,
        );
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function storedValuesOfTheWrongType(): array
    {
        return [
            'true for an integer' => ['retryLimit', true],
            'a fraction for an integer' => ['retryLimit', 1.5],
            'an integer past the bound' => ['retryLimit', 11],
            "'0' for an integer choice" => ['priority', '0'],
            'a number for a text choice' => ['summaryStyle', 1],
            'a JSON array for a text' => ['title', [1, 2]],
            'null for a text' => ['title', null],
            'text shorter than allowed' => ['title', ''],
            "'false' for a boolean" => ['notifyOwner', 'false'],
            '0 for a boolean' => ['notifyOwner', 0],
            '1 for a boolean' => ['notifyOwner', 1],
            'too many fractional digits' => ['weight', '0.101'],
            'a decimal at another scale' => ['weight', '0.5'],
            'a decimal as a number' => ['weight', 0.5],
            'a decimal past its digits' => ['weight', '1000.00'],
            'a case the enum does not have' => ['reviewMode', 'gone'],
            'a backing of the other type' => ['reviewLevel', '1'],
        ];
    }

    #[DataProvider('storedValuesOfTheWrongType')]
    public function test_a_stored_value_its_setting_does_not_accept_is_refused_naming_only_the_setting(
        string $property,
        mixed $stored,
    ): void {
        /**
         * @var Setting $setting
         */
        $setting = $this->settings->{$property};

        $this->expectException(SettingStorageInvalid::class);
        $this->expectExceptionMessage(SettingStorageInvalid::for('Reviews', $setting->key())->getMessage());

        $setting->valueDecodedBy($this->codec, 'Reviews', EncodedValue::of($stored));
    }

    public function test_a_toggle_is_only_a_json_boolean(): void
    {
        $this->assertTrue($this->codec->decodeToggle('Reviews', $this->settings->review, EncodedValue::of(true)));
        $this->assertFalse($this->codec->decodeToggle('Reviews', $this->settings->review, EncodedValue::of(false)));

        $this->expectException(SettingStorageInvalid::class);

        $this->codec->decodeToggle('Reviews', $this->settings->review, EncodedValue::of(1));
    }

    /**
     * @return array<string, array{Closure(SettingCodec, ReviewSetting): EncodedValue, string}>
     */
    public static function valuesOneStepPastABound(): array
    {
        return [
            'an integer above its maximum' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeInteger('Reviews', $settings->retryLimit, 11),
                'retryLimit',
            ],
            'an integer below its minimum' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeInteger('Reviews', $settings->retryLimit, -1),
                'retryLimit',
            ],
            'a decimal past its scale' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeDecimal(
                    'Reviews',
                    $settings->weight,
                    Decimal::parse('0.501'),
                ),
                'weight',
            ],
            'a decimal past its digits' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeDecimal(
                    'Reviews',
                    $settings->weight,
                    Decimal::parse('1000'),
                ),
                'weight',
            ],
            'text shorter than allowed' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeString(
                    'Reviews',
                    $settings->title,
                    '',
                ),
                'title',
            ],
            'a choice not among the options' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeOption(
                    'Reviews',
                    $settings->priority,
                    2,
                ),
                'priority',
            ],
            'a choice of the other type' => [
                fn (
                    SettingCodec $codec,
                    ReviewSetting $settings,
                ) => $codec->encodeOption(
                    'Reviews',
                    $settings->priority,
                    '1',
                ),
                'priority',
            ],

        ];
    }

    /**
     * @param  Closure(SettingCodec, ReviewSetting): EncodedValue  $encode
     */
    #[DataProvider('valuesOneStepPastABound')]
    public function test_a_value_the_setting_does_not_accept_is_refused_naming_the_key_never_the_value(
        Closure $encode,
        string $property,
    ): void {
        /**
         * @var Setting $setting
         */
        $setting = $this->settings->{$property};

        $this->expectException(SettingValueInvalid::class);
        $this->expectExceptionMessage(
            SettingValueInvalid::for('Reviews', $setting->key(), $setting->type())->getMessage(),
        );

        $encode($this->codec, $this->settings);
    }
}

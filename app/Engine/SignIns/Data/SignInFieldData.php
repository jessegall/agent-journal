<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\SignIns\Enums\SignInFieldType;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a form someone signs in to a service with.
 */
#[TypeScript]
final class SignInFieldData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $label
     * @param  SignInFieldType  $type
     * @param  Option<string>  $note  where to find what is filled in
     * @param  Option<SignInStepData>  $laterStep  the step it stands in when it is only needed at times
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly SignInFieldType $type = SignInFieldType::Text,
        public readonly Option $note = new None(),
        #[WithCastAndTransformer(OptionCast::class, SignInStepData::class)]
        public readonly Option $laterStep = new None(),
    ) {}
}

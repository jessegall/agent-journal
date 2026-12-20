<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way to sign in as the form offers it, with its fields.
 */
#[TypeScript]
final class SignInWayData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<SignInFieldData>  $fields
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[DataCollectionOf(SignInFieldData::class)]
        public readonly array $fields,
    ) {}

    /**
     * The way as the form offers it.
     */
    public static function fromSignInChoice(SignInChoiceData $choice): self
    {
        return self::from([
            'key' => $choice->key,
            'label' => $choice->label(),
            'fields' => SignInFieldData::ofChoice($choice),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\SignIns;

use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Contracts\PastedKeyService;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Engine\SignIns\Exceptions\SignInRefused;
use SensitiveParameter;
use Illuminate\Container\Attributes\Scoped;

/**
 * Puts the answers of a sign-in form together: what was typed, and the saved keys that were chosen in its place.
 */
#[Scoped]
final readonly class SignInAnswerReader
{
    public function __construct(private SavedKeyReader $savedKeys) {}

    /**
     * The answers by the name of their field, with the chosen keys of the owner.
     *
     * @param  array<string, string>  $typed
     * @param  array<string, string>  $chosen  what stands for each saved key, by its field
     * @param  string  $ownerId  whose saved keys may be chosen
     * @return SignInAnswers
     *
     * @throws SignInRefused when a chosen key is gone
     */
    public function read(#[SensitiveParameter] array $typed, array $chosen, string $ownerId): SignInAnswers
    {
        $keys = [];

        foreach ($chosen as $field => $token) {
            $keys[$field] = $this->savedKeys->valueOf($token, $ownerId)->getOrThrow(SignInRefused::keyGone($field));
        }

        return new SignInAnswers([...$typed, ...$keys]);
    }

    /**
     * What a machine sent, as answers of the form in which the key of the service is pasted.
     *
     * @param  OutsideService  $service
     * @param  string  $key
     * @param  array<string, string>  $details  whose the key is and at which server, by the name of the field
     * @return SignInAnswers
     */
    public function readFromMachine(
        OutsideService $service,
        #[SensitiveParameter] string $key,
        array $details,
    ): SignInAnswers {
        $keyFields = array_filter(self::fieldsForKey($service), self::takesKey(...));

        return new SignInAnswers([...$details, ...array_fill_keys(array_column($keyFields, 'name'), $key)]);
    }

    /**
     * What is filled in at the service with a key that was made there.
     *
     * @param  OutsideService  $service
     * @return list<SignInFieldData>
     */
    private static function fieldsForKey(OutsideService $service): array
    {
        if ($service instanceof PastedKeyService) {
            return $service->pastedKeyFields();
        }

        return $service->signInFields();
    }

    /**
     * Whether the field takes the key.
     */
    private static function takesKey(SignInFieldData $field): bool
    {
        return $field->type->is(SignInFieldType::Key);
    }
}

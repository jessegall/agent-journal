<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Sessions\MessageKeyFilter;
use Domain\Integrations\Data\ActionOutputData;
use Domain\Integrations\Data\SavedSignInData;
use Domain\Integrations\Exceptions\ActionRefused;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Decides what of a service's answer reaches an agent: plain text, cut to a size it can read, and nothing at all when it
 * holds a key.
 */
final readonly class ActionOutputValidator
{
    /**
     * The most bytes of an answer an agent is given.
     */
    private const int BYTE_LIMIT = 16_384;

    /**
     * The fewest characters of a saved value that are looked for; a shorter one stands in any text.
     */
    private const int SECRET_CHARACTER_MINIMUM = 6;

    /**
     * Characters no answer keeps: control marks except tabs and line ends, and direction marks.
     */
    private const string HIDDEN_CHARACTERS = '/[^\P{Cc}\t\n]|\p{Cf}/u';

    /**
     * The answer as an agent may read it.
     *
     * @param  string  $text
     * @param  bool  $isFailure
     * @param  SavedSignInData  $signIn
     * @return ActionOutputData
     *
     * @throws ActionRefused for an answer that is no text, or that holds a key
     */
    public function validate(
        string $text,
        bool $isFailure,
        #[SensitiveParameter] SavedSignInData $signIn,
    ): ActionOutputData {
        if (! self::isSafe($text, $signIn)) {
            throw ActionRefused::unsafeOutput();
        }

        $visible = implode(Str::of($text)->split(self::HIDDEN_CHARACTERS)->all());

        return ActionOutputData::from([
            'text' => mb_strcut($visible, 0, self::BYTE_LIMIT, 'UTF-8'),
            'isFailure' => $isFailure,
            'isCut' => strlen($visible) > self::BYTE_LIMIT,
        ]);
    }

    /**
     * Whether it is a text without anything that looks like a key or repeats the sign-in.
     */
    private static function isSafe(string $text, #[SensitiveParameter] SavedSignInData $signIn): bool
    {
        if (! mb_check_encoding($text, 'UTF-8') || ! MessageKeyFilter::allows($text)) {
            return false;
        }

        return ! self::holdsSecret($text, $signIn);
    }

    /**
     * Whether the text holds a value the request signed in with, as it is or as JSON, a query or a header writes it.
     */
    private static function holdsSecret(string $text, #[SensitiveParameter] SavedSignInData $signIn): bool
    {
        $forms = array_merge(...array_map(self::writtenForms(...), array_values($signIn->values)));

        return Str::contains($text, $forms);
    }

    /**
     * Every way the secret can stand in an answer; a user name with its password also by the password alone.
     *
     * @param  string  $secret
     * @return list<string>
     */
    private static function writtenForms(#[SensitiveParameter] string $secret): array
    {
        $password = Str::after($secret, ':');
        $inJson = trim(json_encode($password, JSON_THROW_ON_ERROR), '"');
        $forms = [$secret, $password, $inJson, rawurlencode($password), base64_encode($secret)];

        return array_values(array_filter($forms, self::isLongEnough(...)));
    }

    /**
     * Whether the value is long enough to look for.
     */
    private static function isLongEnough(#[SensitiveParameter] string $value): bool
    {
        return mb_strlen($value) >= self::SECRET_CHARACTER_MINIMUM;
    }
}

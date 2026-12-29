<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Settings\Contracts\Settings;
use Illuminate\Support\Str;
use Illuminate\Container\Attributes\Scoped;

/**
 * What this journal is called: the name its owner chose, or else the one it was installed with.
 */
#[Scoped]
final readonly class InstallationName
{
    /**
     * The setting with the name.
     */
    public const string SETTING = 'engine.journal_name';

    /**
     * What a journal is called that got no name at its install.
     */
    public const string UNNAMED = 'Agent Journal';

    /**
     * The names an install has by itself, before anybody chose one.
     */
    private const array PLAIN_NAMES = [self::UNNAMED, 'Journal', 'Laravel'];

    /**
     * How long a name may be; what is longer is cut off.
     */
    private const int LENGTH_LIMIT = 60;

    /**
     * Line ends and control characters, which a terminal would act on.
     */
    private const string LEFT_OUT = '/[\p{C}\p{Zl}\p{Zp}]+/u';

    public function __construct(private Settings $settings) {}

    /**
     * The name on one line; the plain one when nothing is left of what was given.
     */
    public function value(): string
    {
        $given = mb_scrub($this->settings->textOf(self::SETTING));
        $plain = Str::squish((string) preg_replace(self::LEFT_OUT, ' ', $given));
        $name = Str::of($plain)->substr(0, self::LENGTH_LIMIT)->trim();

        if ($name->isEmpty()) {
            return self::UNNAMED;
        }

        return $name->toString();
    }

    /**
     * Whether somebody gave this journal a name.
     */
    public function isGiven(): bool
    {
        return ! in_array($this->value(), self::PLAIN_NAMES, true);
    }
}

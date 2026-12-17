<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The one-time code and the token an account is connected with.
 */
final class UpdateIntegrationAccountData extends JournalData
{
    public function __construct(
        #[Max(100)]
        public readonly string $code,
        #[Max(255)]
        #[SensitiveParameter]
        public readonly string $token,
        #[Max(64)]
        public readonly string|Optional $approval = new Optional(),
    ) {}

    /**
     * The fingerprint of the reads the person approved on the page they connected from; none from the command line.
     *
     * @return Option<string>
     */
    public function approvedReads(): Option
    {
        if (is_string($this->approval)) {
            return new Some($this->approval);
        }

        return None::create();
    }

    /**
     * The code an account waits on with the token that connects it and the reads a page showed, if one did.
     */
    public static function connecting(
        string $code,
        #[SensitiveParameter] string $token,
        string|Optional $approval,
    ): self {
        return self::from(['code' => $code, 'token' => $token, 'approval' => $approval]);
    }
}

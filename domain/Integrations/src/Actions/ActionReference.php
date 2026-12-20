<?php

declare(strict_types=1);

namespace Domain\Integrations\Actions;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The name of one action in one version, as profiles and agents use it: account/version/key. Once the action changes, the
 * name no longer leads to it.
 */
final class ActionReference extends JournalDto
{
    /**
     * An account, a version and a key behind each other.
     */
    private const string FORM = '/\A([0-9a-z]{26})\/(\d{1,9})\/(.+)\z/i';

    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        public readonly int $version,
        public readonly string $key,
    ) {}

    /**
     * The name the text writes; none for a text that writes none.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function read(string $text): Option
    {
        if (preg_match(self::FORM, $text, $found) !== 1) {
            return new None();
        }

        [, $accountId, $version, $key] = $found;

        return new Some(new self($accountId, (int) $version, $key));
    }

    /**
     * The name as a text.
     */
    public function text(): string
    {
        return "{$this->accountId}/{$this->version}/{$this->key}";
    }
}

<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Support\LinkSecret;
use SensitiveParameter;

/**
 * The link of an invite taken apart: the journal it leads to and its code.
 */
final class InviteLink extends JournalDto
{
    /**
     * How the link of an invite is written. Where the name leads is checked when the journal goes there.
     */
    private const string WRITTEN = '~^https://([^/?#@\s]{1,200})/journal-invites/('.LinkSecret::PATTERN.')/?$~iD';

    public function __construct(
        public readonly string $host,
        #[SensitiveParameter]
        public readonly string $code,
    ) {}

    /**
     * What the text holds; refused when it is not the link of an invite.
     */
    public static function of(#[SensitiveParameter] string $text): self
    {
        if (preg_match(self::WRITTEN, trim($text), $found) !== 1) {
            throw JournalLinkRefused::noInviteLink();
        }

        return new self(strtolower($found[1]), $found[2]);
    }

    /**
     * The address of the journal, without a slash behind it.
     */
    public function address(): string
    {
        return "https://{$this->host}";
    }
}

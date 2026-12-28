<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Updates\NetworkAddress;
use Domain\Chat\Data\CreateChatPinData;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * Reads the web addresses outside the journal that a message gives, each with the words its pin shows. An address in
 * code or in a quote is not given to anyone.
 */
final readonly class MessageLinkReader
{
    /**
     * Code blocks, code within a line and the lines of a quote.
     */
    private const array NOT_GIVEN = ['/^ *(```|~~~).*?(?:^ *\1|\z)/ms', '/`[^`\n]*`/', '/^ *>.*$/m'];

    /**
     * A web address.
     */
    private const string ADDRESS = 'https?:\/\/[^\s<>()\[\]"\'`]+';

    /**
     * The marks that end a sentence after an address, or that make it bold.
     */
    private const string SENTENCE_MARKS = '.,;:!?*';

    /**
     * The hosts of the user's own machine.
     */
    private const array LOCAL_HOSTS = ['localhost', '127.0.0.1', '0.0.0.0'];

    public function __construct(
        #[Config('app.url')]
        private string $journalAddress,
        private NetworkAddress $network,
    ) {}

    /**
     * The pins for the addresses of the message, each address once, in the order it gives them.
     *
     * @param  string  $body
     * @return list<CreateChatPinData>
     */
    public function pinsOf(string $body): array
    {
        $given = (string) preg_replace(self::NOT_GIVEN, '', $body);

        preg_match_all('/(?:\[([^\[\]]+)\]\()?('.self::ADDRESS.')/', $given, $found, PREG_SET_ORDER);

        $pins = [];

        foreach ($found as [, $words, $address]) {
            $address = rtrim($address, self::SENTENCE_MARKS);

            if ($this->isOutside($address)) {
                $pins[rtrim($address, '/')] ??= CreateChatPinData::new(self::textOf($words, $address), $address);
            }
        }

        return array_values($pins);
    }

    /**
     * Whether the address leads out of the journal and off the user's machine.
     */
    private function isOutside(string $address): bool
    {
        $host = self::hostOf($address);

        return Str::isUrl($address, ['http', 'https'])
            && ! in_array($host, $this->ownHosts(), true);
    }

    /**
     * The hosts the journal is reached at: the machine itself, the address it is set to and the one on the home network.
     *
     * @return list<string>
     */
    private function ownHosts(): array
    {
        $addresses = [$this->journalAddress, ...$this->network->opened()];

        return [...self::LOCAL_HOSTS, ...array_map(self::hostOf(...), $addresses)];
    }

    /**
     * The words the message gives the link, or the site's name for a bare address.
     */
    private static function textOf(string $words, string $address): string
    {
        $text = Str::of($words)->replace(['*', '_'], '')->squish()->toString();

        if ($text === '' || Str::isUrl($text)) {
            $text = Str::chopStart(self::hostOf($address), 'www.');
        }

        return Str::limit($text, CreateChatPinData::TEXT_LIMIT - 1, '…');
    }

    /**
     * The host in the address, in small letters.
     */
    private static function hostOf(string $address): string
    {
        return Str::lower((string) parse_url($address, PHP_URL_HOST));
    }
}

<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Exceptions\ReplyTagMissing;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Closing words that open at their first byte with ![reply:inbox=INBOX_ID,message=NUMBER] and one space or line
 * break: the agent's reply to that message of that inbox, sent as the bytes after the delimiter, unchanged.
 *
 * @deprecated
 */
final class TaggedReply extends Dto
{
    /**
     * An agent command at byte zero: its action, its raw parameters up to the first closing bracket, one delimiter and
     * the rest.
     */
    private const string COMMAND = '/\A!\[(?<action>[a-z][a-z0-9_]*):(?<pairs>[^\]]*)\][ \n](?<body>.*)\z/s';

    /**
     * One raw parameter: its name, and its value of unreserved bytes and percent escapes.
     */
    private const string PAIR = '/\A(?<name>[a-z][a-z0-9_]*)=(?<value>(?:[A-Za-z0-9._~-]|%[0-9A-Fa-f]{2})+)\z/';

    /**
     * A canonical uppercase ULID.
     */
    private const string INBOX = '/\A[0-9A-HJKMNP-TV-Z]{26}\z/';

    /**
     * A positive decimal number without leading zeros, within the integer range.
     */
    private const string NUMBER = '/\A[1-9][0-9]{0,17}\z/';

    /**
     * A control byte, which no decoded value may hold.
     */
    private const string CONTROL = '/[\x00-\x1F\x7F]/';

    private const string ACTION = 'reply';

    /**
     * The parameters a reply takes, each exactly once, in either order.
     */
    private const array PARAMETERS = [
        'inbox',
        'message',
    ];

    private function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly int $messageNumber,
        public readonly string $body,
    ) {}

    /**
     * Whether the words open with a valid reply command and say something after it.
     */
    public static function isWrittenIn(string $words): bool
    {
        return self::parsedFrom($words)->isDefined();
    }

    /**
     * Whether the words are a tagged reply to the message of this number in this inbox.
     */
    public static function isWrittenTo(string $words, string $inboxId, int $messageNumber): bool
    {
        $reply = self::parsedFrom($words);

        return $reply->isDefined() && $reply->get()->isTo($inboxId, $messageNumber);
    }

    /**
     * @throws ReplyTagMissing
     */
    public static function readFrom(string $words): self
    {
        $reply = self::parsedFrom($words);

        if ($reply->isEmpty()) {
            throw ReplyTagMissing::in($words);
        }

        return $reply->get();
    }

    private function isTo(string $inboxId, int $messageNumber): bool
    {
        return $this->inboxId === $inboxId && $this->messageNumber === $messageNumber;
    }

    /**
     * The reply the words open with; none for ordinary words, an unknown action, a malformed or incomplete command, or
     * a blank body. Such words consume no bytes and trigger nothing.
     *
     * @return Option<self>
     */
    private static function parsedFrom(string $words): Option
    {
        $isCommand = preg_match(self::COMMAND, $words, $tag) === 1;
        $isReplyCommand = $isCommand && $tag['action'] === self::ACTION;

        if (! $isReplyCommand) {
            return None::create();
        }

        $values = self::valuesOf($tag['pairs']);
        $body = $tag['body'];
        $isComplete = $values->isDefined() && trim($body) !== '';

        if (! $isComplete) {
            return None::create();
        }

        return self::replyWith($values->get(), $body);
    }

    /**
     * The reply to the parameters' inbox and message; none when either is not in its canonical form.
     *
     * @param  array<string, string>  $values
     * @return Option<self>
     */
    private static function replyWith(array $values, string $body): Option
    {
        $inbox = $values['inbox'];
        $number = $values['message'];
        $isCanonical = preg_match(self::INBOX, $inbox) === 1 && preg_match(self::NUMBER, $number) === 1;

        if (! $isCanonical) {
            return None::create();
        }

        $inboxId = strtolower($inbox);

        return new Some(new self($inboxId, (int) $number, $body));
    }

    /**
     * The decoded value of each parameter by name, when they are exactly the reply's parameters, each written once
     * and well formed; none otherwise.
     *
     * @return Option<array<string, string>>
     */
    private static function valuesOf(string $pairs): Option
    {
        $values = [];

        foreach (explode(',', $pairs) as $pair) {
            $parsed = self::pairOf($pair);

            if ($parsed->isEmpty()) {
                return None::create();
            }

            [$name, $value] = $parsed->get();

            if (array_key_exists($name, $values)) {
                return None::create();
            }

            $values[$name] = $value;
        }

        $names = array_keys($values);
        sort($names);

        if ($names !== self::PARAMETERS) {
            return None::create();
        }

        return new Some($values);
    }

    /**
     * One parameter's name and its value, decoded once; none for a malformed pair or a value that is not clean UTF-8.
     *
     * @return Option<array{string, string}>
     */
    private static function pairOf(string $pair): Option
    {
        $isPair = preg_match(self::PAIR, $pair, $pieces) === 1;

        if (! $isPair) {
            return None::create();
        }

        $value = rawurldecode($pieces['value']);
        $isClean = mb_check_encoding($value, 'UTF-8') && preg_match(self::CONTROL, $value) !== 1;

        if (! $isClean) {
            return None::create();
        }

        return new Some([$pieces['name'], $value]);
    }
}

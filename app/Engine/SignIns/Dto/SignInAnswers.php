<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\SignIns\Exceptions\SignInRefused;
use SensitiveParameter;

/**
 * What someone filled in to sign in to a service.
 */
final class SignInAnswers extends JournalDto
{
    /**
     * One word without a character that ends it, as a program gets it in its environment.
     */
    private const string KEY = '/^[\x21-\x7e]+$/D';

    /**
     * @param  array<string, string>  $values  by the name of the field
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly array $values,
    ) {}

    /**
     * What was filled in at the field; none for one that was left empty.
     *
     * @param  string  $field
     * @return Option<string>
     */
    public function find(string $field): Option
    {
        return Option::fromArraysValue($this->values, $field)->filter(static fn (string $value): bool => $value !== '');
    }

    /**
     * What was filled in at a field that has to be.
     *
     * @throws SignInRefused
     */
    public function valueOf(string $field): string
    {
        return $this->find($field)->getOrThrow(SignInRefused::needs($field));
    }

    /**
     * The key at the field, as a program can be given it.
     *
     * @throws SignInRefused
     */
    public function keyOf(string $field): string
    {
        $key = trim($this->valueOf($field));

        if (preg_match(self::KEY, $key) !== 1) {
            throw SignInRefused::notValid($field);
        }

        return $key;
    }
}

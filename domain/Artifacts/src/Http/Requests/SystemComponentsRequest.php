<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the components of a design system, with the group and the words its query names.
 */
#[Scoped]
final class SystemComponentsRequest extends SystemRequest
{
    private const int WORDS_LIMIT = 80;

    /**
     * The group asked for; none for all of them.
     *
     * @return Option<string>
     */
    public function group(): Option
    {
        return $this->wordsIn('group');
    }

    /**
     * The words to find; none for no search.
     *
     * @return Option<string>
     */
    public function search(): Option
    {
        return $this->wordsIn('search');
    }

    /**
     * @param  string  $key
     * @return Option<string>
     */
    private function wordsIn(string $key): Option
    {
        return Option::fromValue(mb_substr(trim($this->string($key)->value()), 0, self::WORDS_LIMIT));
    }
}

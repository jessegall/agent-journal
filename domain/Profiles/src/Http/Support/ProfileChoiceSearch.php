<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Support;

use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * The words the menus of a profile's page look for their choices with.
 */
final readonly class ProfileChoiceSearch
{
    public function __construct(private Request $request) {}

    /**
     * The words the name of a skill to add holds; none for any.
     *
     * @return Option<string>
     */
    public function skillWords(): Option
    {
        return $this->wordsOf('skillSearch');
    }

    /**
     * The words the name of an image holds; none for any.
     *
     * @return Option<string>
     */
    public function imageWords(): Option
    {
        return $this->wordsOf('imageSearch');
    }

    /**
     * The words under the name in the query; none when there are none.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function wordsOf(string $name): Option
    {
        $words = $this->request->string($name)->trim()->value();

        return Option::fromValue($words)->filter(filled(...));
    }
}

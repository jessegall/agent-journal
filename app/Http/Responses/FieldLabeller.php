<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Engine\Options\Option;
use App\Http\Middleware\SensitiveRoute;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Names each field of a refused form by the label the form showed, which the form sends along as "labels".
 */
final readonly class FieldLabeller
{
    /**
     * The value of a request that holds each field's label by the field's name.
     */
    private const string LABELS = 'labels';

    public function __construct(private Request $request) {}

    /**
     * The same refusal with the labels in its messages; a refusal of a request without labels as it is.
     */
    public function labelled(ValidationException $refused): ValidationException
    {
        $labels = $this->submittedLabels();
        $validator = $refused->validator;
        $isNotLabelled = $labels->isEmpty() || ! $validator instanceof Validator || $validator->getRules() === [];

        if ($isNotLabelled) {
            return $refused;
        }

        $names = self::labelsByPath($refused, $labels);

        $validator->addCustomAttributes($names)->passes();

        return new ValidationException($validator, $refused->response, $refused->errorBag);
    }

    /**
     * The labels the form sent; none from a form that carries a secret, as its refusals repeat nothing that was sent.
     *
     * @return Collection<array-key, mixed>
     */
    private function submittedLabels(): Collection
    {
        if (SensitiveRoute::isSensitive($this->request)) {
            return new Collection();
        }

        return $this->request->collect(self::LABELS);
    }

    /**
     * The label of each refused field by its path, without the fields the form gave none.
     *
     * @param  ValidationException  $refused
     * @param  Collection<array-key, mixed>  $labels
     * @return array<string, string>
     */
    private static function labelsByPath(ValidationException $refused, Collection $labels): array
    {
        $names = [];

        foreach (array_keys($refused->errors()) as $path) {
            foreach (self::labelOf($path, $labels) as $label) {
                $names[$path] = $label;
            }
        }

        return $names;
    }

    /**
     * The label of the first field the path names; none when it names none, or the form gave that field no label.
     *
     * @param  string  $path
     * @param  Collection<array-key, mixed>  $labels
     * @return Option<string>
     */
    private static function labelOf(string $path, Collection $labels): Option
    {
        $field = array_find(explode('.', $path), $labels->has(?));

        return Option::fromValue($field)
            ->map(static fn (string $found): string => (string) $labels->get($found))
            ->flatMap(Option::fromValue(...));
    }
}

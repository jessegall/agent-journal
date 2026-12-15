<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\RootModel;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Domains\CommandIdScan;

/**
 * The models of a set of folders by short name, to find the model an id name such as inboxIds or sessionId names.
 */
final readonly class ModelIndex
{
    /**
     * @param  array<string, string>  $models  each model class by its short name
     */
    private function __construct(private array $models) {}

    /**
     * @param  list<string>  $folders
     * @return self
     */
    public static function in(array $folders): self
    {
        $models = [];

        foreach (CodeValidatorRegistry::findingsInFolders(CommandIdScan::class, $folders) as $facts) {
            foreach ($facts as $fact) {
                if ($fact['fact'] === 'model') {
                    $models[class_basename($fact['class'])] = $fact['class'];
                }
            }
        }

        return new self($models);
    }

    /**
     * The model an id name names, such as Inbox for inboxIds and AgentSession for sessionId; empty when no model, or
     * more than one, has that name.
     */
    public function modelOf(string $id): string
    {
        $subject = Str::studly(Str::singular(Str::beforeLast($id, 'Id')));
        $matching = array_filter($this->models, static fn (string $model, string $short) => str_ends_with($short, $subject), ARRAY_FILTER_USE_BOTH);
        $exact = $this->models[$subject] ?? '';

        if ($exact !== '') {
            return $exact;
        }

        if (count($matching) === 1) {
            return array_values($matching)[0];
        }

        return '';
    }

    /**
     * Whether the id name names a model, and that model is no root.
     */
    public function namesChild(string $id): bool
    {
        $model = $this->modelOf($id);

        return $model !== '' && ! Reflector::matchesType($model, RootModel::class);
    }
}

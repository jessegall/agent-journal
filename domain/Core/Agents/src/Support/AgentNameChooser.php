<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Files\JournalFilesystem;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Arr;

/**
 * Chooses a name for an agent nobody named: a first name and a last name from two long lists, which no agent has yet.
 */
final readonly class AgentNameChooser
{
    /**
     * The folder with the two lists, a name on each line.
     */
    private const string NAMES_FOLDER = 'domain/Core/Agents/resources/names';

    /**
     * How many names are drawn at most; the last one is taken also when an agent has it.
     */
    private const int DRAWS_LIMIT = 20;

    public function __construct(private JournalFilesystem $files) {}

    /**
     * A name no agent has yet.
     */
    public function choose(): string
    {
        $firstNames = $this->namesIn('first-names.txt');
        $lastNames = $this->namesIn('last-names.txt');
        $draws = 0;

        do {
            $name = Arr::random($firstNames).' '.Arr::random($lastNames);
            $draws++;
        } while ($draws < self::DRAWS_LIMIT && Agent::query()->where('name', $name)->exists());

        return $name;
    }

    /**
     * The names of one list.
     *
     * @param  string  $list
     * @return list<string>
     */
    private function namesIn(string $list): array
    {
        return explode("\n", trim($this->files->get(base_path(self::NAMES_FOLDER."/{$list}"))));
    }
}

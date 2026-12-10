<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Models\Script;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One script beside the list. Opening it changes nothing.
 */
final class ScriptShowPage extends ScriptsPageLayout
{
    private const string OWNER = 'Owner';

    protected function selectedKey(Request $request): string|null
    {
        return $this->scriptId($request);
    }

    protected function reader(Request $request): Option
    {
        $script = $this->scripts->findOrFail($this->scriptId($request));
        $reader = RecordReaderData::from([
            'title' => $script->name,
            'subtitle' => Optional::create(),
            'fields' => $this->fieldsOf($script),
            'body' => $script->source,
        ]);

        return Some::create($reader);
    }

    /**
     * The script's short values.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Script $script): array
    {
        return [
            ReaderFieldData::from(['label' => self::OWNER, 'value' => $script->actor_id]),
        ];
    }

    /**
     * The id of the script in the address.
     */
    private function scriptId(Request $request): string
    {
        return (string) $request->route('script');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\JsonDecodeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Decoded JSON is read into a Data class, so its shape is written down: every json_decode in app/ and the domains goes
 * straight to a Spatie value class's from(), collect() or validateAndCreate(). The Files area is left out, and only
 * ANY_JSON_METHODS may decode JSON of no fixed shape.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app/ and the domains.')]
final class JsonIntoDataTest extends TestCase
{
    private const string HOW_TO_FIX = 'These json_decode calls read JSON as a loose array; '
        ."hand the result straight to a Spatie value class's from(); ColumnJsonTest lists them:\n";

    private const array RECIPIENTS = [
        'from',
        'collect',
        'validateAndCreate',
    ];

    /**
     * The only methods allowed #[DecodesAnyJson], each because its JSON has no shape the journal names, such as a
     * stored value of any type, a tool's own JSON line, a driver's own state file or settings, or a page's layout as
     * the page wrote it, a route's JSON answer kept in the request log, or a script's literal of any JSON type.
     */
    private const array ANY_JSON_METHODS = [
        'App\\Accounts\\AccountLoginService::secretsIn',
        'App\\Settings\\Storage\\EncodedValue::jsonSerialize',
        'App\\Records\\Support\\Casts\\SettingsDocumentCast::get',
        'App\\Processes\\DeclarativeReader::lineOf',
        'App\\Console\\Concerns\\RunsApiPipelines::jsonOption',
        'Domain\\Profiles\\Console\\Commands\\ImportProfileDraftCommand::readCommands',
        'App\\Skills\\ConditionTree::fromJson',
        'App\\Http\\Requests\\Log\\Dtos\\RecordedRequest::responseBodyOf',
        'Domain\\Scripts\\Support\\ConditionParser::literal',
    ];

    public function test_every_decoded_json_goes_straight_into_a_data_class(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $loose = [];

        foreach (ArchitectureTester::findingsInFolders(JsonDecodeScan::class, $folders) as $path => $decodes) {
            $relative = substr($path, strlen(base_path()) + 1);

            // The Files area decodes a file as it reads it, behind the Files contract.
            if ($relative === 'app/Support/Files/FileService.php') {
                continue;
            }

            foreach ($decodes as $decode) {
                $isAllowedAnyJson = in_array($decode['marked'], self::ANY_JSON_METHODS, true);

                if (! $isAllowedAnyJson && ! self::goesIntoData($decode['class'], $decode['method'])) {
                    $loose[] = "{$relative}:{$decode['line']}";
                }
            }
        }

        $this->assertNoResults(
            $loose,
            self::HOW_TO_FIX.implode("\n", $loose),
        );
    }

    private static function goesIntoData(string|null $class = null, string|null $method = null): bool
    {
        return $class !== null
            && in_array($method, self::RECIPIENTS, true)
            && Reflector::factory()->isSubclassOf($class, BaseData::class);
    }
}

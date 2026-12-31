<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Controllers\Setup\ConfirmTwoStepController;
use App\Http\Controllers\SignIn\ConfirmSignInCodeController;
use App\Http\Controllers\SignIn\SignInController;
use App\Http\Data\CreationFieldData;
use App\Http\Requests\Concerns\ChoosesPassword;
use App\Http\Requests\ConfirmPasswordRequest;
use App\Http\Requests\SignInRequest;
use Domain\Secrets\Data\SecretActionsData;
use Domain\Secrets\Http\Layouts\SecretsPageLayout;
use Illuminate\Auth\AuthManager;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Hashing\HashManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\ConfirmPassword;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds code that checks a password or a sign-in code by itself, or asks for a password in a form of its own. Each fact
 * is "line<TAB>what it does<TAB>class".
 *
 * @extends CodeValidator<string>
 */
final readonly class OwnPasswordCheckValidator extends CodeValidator
{
    /**
     * The classes that may, with the reason.
     *
     * @var array<class-string, string>
     */
    private const array EXCEPTIONS = [
        ConfirmPasswordRequest::class => 'the one place where the password is asked again',
        SignInRequest::class => 'signing in',
        SignInController::class => 'signing in',
        ConfirmSignInCodeController::class => 'the second step of signing in',
        ConfirmTwoStepController::class => 'turning the second step on during the first setup',
        ChoosesPassword::class => 'a first password, chosen in the first setup or by a user who joins',
        SecretActionsData::class => 'a field that hides the value of a secret, which is no password of a user',
        SecretsPageLayout::class => 'a field that hides the value of a secret, which is no password of a user',
    ];

    /**
     * What each class that knows passwords checks one with.
     *
     * @var array<class-string, list<string>>
     */
    private const array CHECKS = [
        Auth::class => self::GUARD_CHECKS,
        AuthManager::class => self::GUARD_CHECKS,
        Factory::class => self::GUARD_CHECKS,
        Guard::class => self::GUARD_CHECKS,
        StatefulGuard::class => self::GUARD_CHECKS,
        UserProvider::class => ['validatecredentials'],
        Hash::class => ['check'],
        Hasher::class => ['check'],
        HashManager::class => ['check'],
        CreationFieldData::class => ['password'],
    ];

    /**
     * The methods of a guard that check a password, in small letters.
     */
    private const array GUARD_CHECKS = [
        'attempt',
        'attemptwhen',
        'basic',
        'once',
        'oncebasic',
        'validate',
        'validatecredentials',
    ];

    /**
     * The classes of the packages that check a password or a code, whatever is done with them.
     */
    private const array CHECKERS = [
        ConfirmPassword::class,
        RequirePassword::class,
        TwoFactorAuthenticationProvider::class,
    ];

    /**
     * The rule of Laravel that compares a field with the password of the user.
     */
    private const string PASSWORD_RULE = 'current_password';

    /**
     * The name of Laravel's own middleware for a password.
     */
    private const string LARAVEL_MIDDLEWARE = 'password.confirm';

    /**
     * @param  array<string, string>  $exceptions  the classes that may, with the reason
     */
    public function __construct(private array $exceptions = self::EXCEPTIONS) {}

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'own-password-checks:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [...parent::paths(), base_path('routes'), ...self::domainFolders('routes')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = self::middlewareIn($file->statements);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $name = (string) $class->namespacedName;

            foreach (self::checksIn($class) as $check) {
                $facts[] = "{$check}\t{$name}";
            }
        }

        return array_values(array_unique($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $checks) {
            $file = Str::after($path, base_path().'/');

            foreach ($checks as $check) {
                [$line, $what, $class] = explode("\t", $check);

                if (! isset($this->exceptions[$class])) {
                    $faults[] = "{$file}:{$line}\t{$what}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Only signing in checks a password. Does an action need it first? Put #[PasswordRequired] on its form request '
            .'or on its #[PageCommand], let the form request implement RequiresPassword when it names the action, or give the '
            .'route the middleware RequirePassword. The journal then asks for it in its own dialog and runs the action after.';
    }

    // ----------[ Internals ]----------

    /**
     * The lines that give a route Laravel's own middleware for a password.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function middlewareIn(array $statements): array
    {
        $facts = [];

        foreach ([MethodCall::class, StaticCall::class] as $type) {
            foreach (NodeIndex::findInstanceOf($statements, $type) as $call) {
                if (self::methodOf($call) !== 'middleware') {
                    continue;
                }

                foreach (NodeIndex::findInstanceOf($call->args, String_::class) as $text) {
                    if (Str::before($text->value, ':') === self::LARAVEL_MIDDLEWARE) {
                        $facts[] = "{$text->getStartLine()}\t".self::LARAVEL_MIDDLEWARE."\t";
                    }
                }
            }
        }

        return $facts;
    }

    /**
     * Every check of a password in the class, as "line<TAB>what it does".
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function checksIn(ClassLike $class): array
    {
        return [
            ...self::rulesIn($class),
            ...self::checkersIn($class),
            ...self::callsIn($class),
        ];
    }

    /**
     * The rules of the class that compare a password, or that take one as input.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function rulesIn(ClassLike $class): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, String_::class) as $text) {
            if (Str::before($text->value, ':') === self::PASSWORD_RULE) {
                $facts[] = "{$text->getStartLine()}\t".self::PASSWORD_RULE;
            }
        }

        foreach (NodeIndex::findInstanceOf($class, ClassMethod::class) as $method) {
            if ($method->name->toLowerString() !== 'rules') {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($method, ArrayItem::class) as $item) {
                if ($item->key instanceof String_ && $item->key->value === 'password') {
                    $facts[] = "{$item->getStartLine()}\ta rule for a password";
                }
            }
        }

        return $facts;
    }

    /**
     * The places in the class that name a class of a package that checks a password or a code.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function checkersIn(ClassLike $class): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
            if (in_array($name->toString(), self::CHECKERS, true)) {
                $facts[] = "{$name->getStartLine()}\t{$name->getLast()}";
            }
        }

        return $facts;
    }

    /**
     * The calls in the class that check a password.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function callsIn(ClassLike $class): array
    {
        $facts = [];
        $types = self::typesIn($class);

        foreach (NodeIndex::findInstanceOf($class, FuncCall::class) as $call) {
            if ($call->name instanceof Name && $call->name->getLast() === 'password_verify') {
                $facts[] = "{$call->getStartLine()}\tpassword_verify";
            }
        }

        foreach (NodeIndex::findInstanceOf($class, StaticCall::class) as $call) {
            $owner = $call->class instanceof Name ? $call->class->toString() : '';

            $facts = [...$facts, ...self::checkOf($owner, $call)];
        }

        foreach (NodeIndex::findInstanceOf($class, MethodCall::class) as $call) {
            $facts = [...$facts, ...self::checkOf(self::typeOf($call->var, $types), $call)];
        }

        return $facts;
    }

    /**
     * The call as a fact when the class it is made on checks a password with it; none otherwise.
     *
     * @param  string  $owner
     * @param  MethodCall|StaticCall  $call
     * @return list<string>
     */
    private static function checkOf(string $owner, MethodCall|StaticCall $call): array
    {
        if (! in_array(self::methodOf($call), self::CHECKS[$owner] ?? [], true)) {
            return [];
        }

        return ["{$call->getStartLine()}\t".class_basename($owner)."::{$call->name->toString()}"];
    }

    /**
     * The name of the method called, in small letters; blank for one that is worked out.
     */
    private static function methodOf(MethodCall|StaticCall $call): string
    {
        return $call->name instanceof Identifier ? $call->name->toLowerString() : '';
    }

    /**
     * The class behind the expression: that of a typed property or parameter, or Auth for a guard it was asked for.
     *
     * @param  Expr  $expression
     * @param  array<string, string>  $types
     * @return string
     */
    private static function typeOf(Expr $expression, array $types): string
    {
        return match (true) {
            $expression instanceof Variable && is_string($expression->name) => $types[$expression->name] ?? '',
            $expression instanceof PropertyFetch => $types[self::nameOf($expression->name)] ?? '',
            $expression instanceof FuncCall && self::nameOf($expression->name) === 'auth' => Auth::class,
            $expression instanceof StaticCall && self::methodOf($expression) === 'guard' => Auth::class,
            $expression instanceof MethodCall && self::methodOf($expression) === 'guard' => Auth::class,
            $expression instanceof MethodCall && self::methodOf($expression) === 'getprovider' => UserProvider::class,
            default => '',
        };
    }

    /**
     * The last part of the name; blank for one that is worked out.
     */
    private static function nameOf(Node $name): string
    {
        return match (true) {
            $name instanceof Name => $name->getLast(),
            $name instanceof Identifier => $name->toString(),
            default => '',
        };
    }

    /**
     * The class each property and parameter of the class is typed with, by its name.
     *
     * @param  ClassLike  $class
     * @return array<string, string>
     */
    private static function typesIn(ClassLike $class): array
    {
        $types = [];

        foreach (NodeIndex::findInstanceOf($class, Param::class) as $parameter) {
            if ($parameter->type instanceof Name && $parameter->var instanceof Variable) {
                $types[(string) $parameter->var->name] = $parameter->type->toString();
            }
        }

        foreach (NodeIndex::findInstanceOf($class, Property::class) as $property) {
            foreach ($property->props as $declared) {
                if ($property->type instanceof Name) {
                    $types[$declared->name->toString()] = $property->type->toString();
                }
            }
        }

        return $types;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/OwnPasswordChecks';

                return [
                    new FixtureCase(
                        'each way to check a password by itself is found',
                        ["{$folder}/ShelfRequest.php", "{$folder}/ClearShelfController.php", "{$folder}/routes.php"],
                        [
                            "{$folder}/ClearShelfController.php:29\tConfirmPassword",
                            "{$folder}/ClearShelfController.php:30\tTwoFactorAuthenticationProvider",
                            "{$folder}/ClearShelfController.php:42\tpassword_verify",
                            "{$folder}/ClearShelfController.php:35\tHash::check",
                            "{$folder}/ClearShelfController.php:37\tAuth::validate",
                            "{$folder}/ClearShelfController.php:38\tAuth::attempt",
                            "{$folder}/ClearShelfController.php:43\tCreationFieldData::password",
                            "{$folder}/ClearShelfController.php:36\tHasher::check",
                            "{$folder}/ClearShelfController.php:39\tStatefulGuard::validate",
                            "{$folder}/ClearShelfController.php:40\tAuth::attempt",
                            "{$folder}/ClearShelfController.php:41\tUserProvider::validateCredentials",
                            "{$folder}/ShelfRequest.php:19\tcurrent_password",
                            "{$folder}/ShelfRequest.php:19\ta rule for a password",
                            "{$folder}/routes.php:9\tpassword.confirm",
                        ],
                    ),
                    new FixtureCase(
                        'the three ways of the journal, and calls that only look like a check, are left alone',
                        ["{$folder}/ConfirmedShelfRequest.php"],
                        [],
                    ),
                    new FixtureCase(
                        'an exception is one class with its reason, and not another class of the same name',
                        ["{$folder}/ShelfRequest.php", "{$folder}/Other/ShelfRequest.php"],
                        [
                            "{$folder}/Other/ShelfRequest.php:16\ta rule for a password",
                        ],
                        configuredValidator: new OwnPasswordCheckValidator([
                            'Tests\\Fixtures\\OwnPasswordChecks\\ShelfRequest' => 'signing in',
                        ]),
                    ),
                ];
            }
        };
    }
}

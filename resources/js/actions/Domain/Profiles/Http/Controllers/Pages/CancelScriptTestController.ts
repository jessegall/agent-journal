import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:20
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
const CancelScriptTestController = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelScriptTestController.url(args, options),
    method: 'post',
})

CancelScriptTestController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/runs/{run}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:20
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
CancelScriptTestController.url = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            run: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        run: args.run,
    }

    return CancelScriptTestController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:20
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
CancelScriptTestController.post = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelScriptTestController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:20
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
const CancelScriptTestControllerForm = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelScriptTestController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:20
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
CancelScriptTestControllerForm.post = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelScriptTestController.url(args, options),
    method: 'post',
})

CancelScriptTestController.form = CancelScriptTestControllerForm

export default CancelScriptTestController
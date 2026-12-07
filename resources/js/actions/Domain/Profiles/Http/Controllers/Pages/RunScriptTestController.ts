import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
const RunScriptTestController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RunScriptTestController.url(args, options),
    method: 'post',
})

RunScriptTestController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
RunScriptTestController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return RunScriptTestController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
RunScriptTestController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RunScriptTestController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
const RunScriptTestControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RunScriptTestController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
RunScriptTestControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RunScriptTestController.url(args, options),
    method: 'post',
})

RunScriptTestController.form = RunScriptTestControllerForm

export default RunScriptTestController
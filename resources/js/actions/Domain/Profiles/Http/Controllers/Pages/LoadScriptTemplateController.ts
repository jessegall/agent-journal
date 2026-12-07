import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
const LoadScriptTemplateController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LoadScriptTemplateController.url(args, options),
    method: 'post',
})

LoadScriptTemplateController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/template',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
LoadScriptTemplateController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return LoadScriptTemplateController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
LoadScriptTemplateController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LoadScriptTemplateController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
const LoadScriptTemplateControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LoadScriptTemplateController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
LoadScriptTemplateControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LoadScriptTemplateController.url(args, options),
    method: 'post',
})

LoadScriptTemplateController.form = LoadScriptTemplateControllerForm

export default LoadScriptTemplateController
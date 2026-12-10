import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:21
* @route '/scripts/{profile}/draft/publish'
*/
const SaveScriptRevisionPageController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveScriptRevisionPageController.url(args, options),
    method: 'post',
})

SaveScriptRevisionPageController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/publish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:21
* @route '/scripts/{profile}/draft/publish'
*/
SaveScriptRevisionPageController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SaveScriptRevisionPageController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:21
* @route '/scripts/{profile}/draft/publish'
*/
SaveScriptRevisionPageController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveScriptRevisionPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:21
* @route '/scripts/{profile}/draft/publish'
*/
const SaveScriptRevisionPageControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveScriptRevisionPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:21
* @route '/scripts/{profile}/draft/publish'
*/
SaveScriptRevisionPageControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveScriptRevisionPageController.url(args, options),
    method: 'post',
})

SaveScriptRevisionPageController.form = SaveScriptRevisionPageControllerForm

export default SaveScriptRevisionPageController
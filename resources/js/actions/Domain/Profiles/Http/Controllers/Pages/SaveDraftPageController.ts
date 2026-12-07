import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
const SaveDraftPageController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveDraftPageController.url(args, options),
    method: 'post',
})

SaveDraftPageController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
SaveDraftPageController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SaveDraftPageController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
SaveDraftPageController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
const SaveDraftPageControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
SaveDraftPageControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveDraftPageController.url(args, options),
    method: 'post',
})

SaveDraftPageController.form = SaveDraftPageControllerForm

export default SaveDraftPageController
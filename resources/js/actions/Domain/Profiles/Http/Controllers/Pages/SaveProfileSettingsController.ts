import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/save'
*/
const SaveProfileSettingsController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveProfileSettingsController.url(args, options),
    method: 'post',
})

SaveProfileSettingsController.definition = {
    methods: ["post"],
    url: '/accounts/profiles/{profile}/settings/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/save'
*/
SaveProfileSettingsController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SaveProfileSettingsController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/save'
*/
SaveProfileSettingsController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveProfileSettingsController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/save'
*/
const SaveProfileSettingsControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveProfileSettingsController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/save'
*/
SaveProfileSettingsControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveProfileSettingsController.url(args, options),
    method: 'post',
})

SaveProfileSettingsController.form = SaveProfileSettingsControllerForm

export default SaveProfileSettingsController
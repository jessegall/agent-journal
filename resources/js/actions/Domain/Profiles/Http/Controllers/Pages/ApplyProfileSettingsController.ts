import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/apply'
*/
const ApplyProfileSettingsController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyProfileSettingsController.url(args, options),
    method: 'post',
})

ApplyProfileSettingsController.definition = {
    methods: ["post"],
    url: '/accounts/profiles/{profile}/settings/apply',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/apply'
*/
ApplyProfileSettingsController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApplyProfileSettingsController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/apply'
*/
ApplyProfileSettingsController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyProfileSettingsController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/apply'
*/
const ApplyProfileSettingsControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApplyProfileSettingsController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ApplyProfileSettingsController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ApplyProfileSettingsController.php:21
* @route '/accounts/profiles/{profile}/settings/apply'
*/
ApplyProfileSettingsControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApplyProfileSettingsController.url(args, options),
    method: 'post',
})

ApplyProfileSettingsController.form = ApplyProfileSettingsControllerForm

export default ApplyProfileSettingsController
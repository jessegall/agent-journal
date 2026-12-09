import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
const ValidateDraftPageController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ValidateDraftPageController.url(args, options),
    method: 'post',
})

ValidateDraftPageController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/validate',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
ValidateDraftPageController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ValidateDraftPageController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
ValidateDraftPageController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ValidateDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
const ValidateDraftPageControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ValidateDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
ValidateDraftPageControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ValidateDraftPageController.url(args, options),
    method: 'post',
})

ValidateDraftPageController.form = ValidateDraftPageControllerForm

export default ValidateDraftPageController
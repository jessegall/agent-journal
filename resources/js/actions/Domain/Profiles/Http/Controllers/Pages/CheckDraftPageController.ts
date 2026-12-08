import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CheckDraftPageController.php:24
* @route '/scripts/{profile}/draft/check'
*/
const CheckDraftPageController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDraftPageController.url(args, options),
    method: 'post',
})

CheckDraftPageController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CheckDraftPageController.php:24
* @route '/scripts/{profile}/draft/check'
*/
CheckDraftPageController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CheckDraftPageController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CheckDraftPageController.php:24
* @route '/scripts/{profile}/draft/check'
*/
CheckDraftPageController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CheckDraftPageController.php:24
* @route '/scripts/{profile}/draft/check'
*/
const CheckDraftPageControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CheckDraftPageController.php:24
* @route '/scripts/{profile}/draft/check'
*/
CheckDraftPageControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckDraftPageController.url(args, options),
    method: 'post',
})

CheckDraftPageController.form = CheckDraftPageControllerForm

export default CheckDraftPageController
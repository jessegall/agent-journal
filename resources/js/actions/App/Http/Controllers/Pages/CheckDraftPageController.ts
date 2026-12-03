import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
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
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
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
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
CheckDraftPageController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
const CheckDraftPageControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
CheckDraftPageControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckDraftPageController.url(args, options),
    method: 'post',
})

CheckDraftPageController.form = CheckDraftPageControllerForm

export default CheckDraftPageController
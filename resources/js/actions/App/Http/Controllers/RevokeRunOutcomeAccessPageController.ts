import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
const RevokeRunOutcomeAccessPageController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RevokeRunOutcomeAccessPageController.url(args, options),
    method: 'post',
})

RevokeRunOutcomeAccessPageController.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/outcome/revocation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
RevokeRunOutcomeAccessPageController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return RevokeRunOutcomeAccessPageController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
RevokeRunOutcomeAccessPageController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RevokeRunOutcomeAccessPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
const RevokeRunOutcomeAccessPageControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevokeRunOutcomeAccessPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
RevokeRunOutcomeAccessPageControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevokeRunOutcomeAccessPageController.url(args, options),
    method: 'post',
})

RevokeRunOutcomeAccessPageController.form = RevokeRunOutcomeAccessPageControllerForm

export default RevokeRunOutcomeAccessPageController
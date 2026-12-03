import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
const SuggestPlanGraphPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SuggestPlanGraphPageController.url(args, options),
    method: 'post',
})

SuggestPlanGraphPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/graph/suggest',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
SuggestPlanGraphPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { plan: args }
    }

    if (Array.isArray(args)) {
        args = {
            plan: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
    }

    return SuggestPlanGraphPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
SuggestPlanGraphPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SuggestPlanGraphPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
const SuggestPlanGraphPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SuggestPlanGraphPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
SuggestPlanGraphPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SuggestPlanGraphPageController.url(args, options),
    method: 'post',
})

SuggestPlanGraphPageController.form = SuggestPlanGraphPageControllerForm

export default SuggestPlanGraphPageController
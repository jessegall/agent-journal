import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
const CancelPlanPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelPlanPageController.url(args, options),
    method: 'post',
})

CancelPlanPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
CancelPlanPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CancelPlanPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
CancelPlanPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelPlanPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
const CancelPlanPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelPlanPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
CancelPlanPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelPlanPageController.url(args, options),
    method: 'post',
})

CancelPlanPageController.form = CancelPlanPageControllerForm

export default CancelPlanPageController
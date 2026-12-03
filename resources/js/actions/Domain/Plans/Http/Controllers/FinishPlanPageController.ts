import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
const FinishPlanPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FinishPlanPageController.url(args, options),
    method: 'post',
})

FinishPlanPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
FinishPlanPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return FinishPlanPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
FinishPlanPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FinishPlanPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
const FinishPlanPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: FinishPlanPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
FinishPlanPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: FinishPlanPageController.url(args, options),
    method: 'post',
})

FinishPlanPageController.form = FinishPlanPageControllerForm

export default FinishPlanPageController
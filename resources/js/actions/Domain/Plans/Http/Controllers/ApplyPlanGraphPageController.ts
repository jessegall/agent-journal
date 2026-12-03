import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
const ApplyPlanGraphPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyPlanGraphPageController.url(args, options),
    method: 'post',
})

ApplyPlanGraphPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/graph/apply',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
ApplyPlanGraphPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApplyPlanGraphPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
ApplyPlanGraphPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyPlanGraphPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
const ApplyPlanGraphPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApplyPlanGraphPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
ApplyPlanGraphPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApplyPlanGraphPageController.url(args, options),
    method: 'post',
})

ApplyPlanGraphPageController.form = ApplyPlanGraphPageControllerForm

export default ApplyPlanGraphPageController
import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
const RequestPlanChangesPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestPlanChangesPageController.url(args, options),
    method: 'post',
})

RequestPlanChangesPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review/changes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
RequestPlanChangesPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RequestPlanChangesPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
RequestPlanChangesPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestPlanChangesPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
const RequestPlanChangesPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestPlanChangesPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
RequestPlanChangesPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestPlanChangesPageController.url(args, options),
    method: 'post',
})

RequestPlanChangesPageController.form = RequestPlanChangesPageControllerForm

export default RequestPlanChangesPageController
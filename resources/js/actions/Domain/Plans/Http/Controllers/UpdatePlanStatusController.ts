import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\UpdatePlanStatusController::__invoke
* @see domain/Plans/src/Http/Controllers/UpdatePlanStatusController.php:28
* @route '/plans/{plan}/status'
*/
const UpdatePlanStatusController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdatePlanStatusController.url(args, options),
    method: 'post',
})

UpdatePlanStatusController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/status',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\UpdatePlanStatusController::__invoke
* @see domain/Plans/src/Http/Controllers/UpdatePlanStatusController.php:28
* @route '/plans/{plan}/status'
*/
UpdatePlanStatusController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdatePlanStatusController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\UpdatePlanStatusController::__invoke
* @see domain/Plans/src/Http/Controllers/UpdatePlanStatusController.php:28
* @route '/plans/{plan}/status'
*/
UpdatePlanStatusController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdatePlanStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\UpdatePlanStatusController::__invoke
* @see domain/Plans/src/Http/Controllers/UpdatePlanStatusController.php:28
* @route '/plans/{plan}/status'
*/
const UpdatePlanStatusControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdatePlanStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\UpdatePlanStatusController::__invoke
* @see domain/Plans/src/Http/Controllers/UpdatePlanStatusController.php:28
* @route '/plans/{plan}/status'
*/
UpdatePlanStatusControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdatePlanStatusController.url(args, options),
    method: 'post',
})

UpdatePlanStatusController.form = UpdatePlanStatusControllerForm

export default UpdatePlanStatusController
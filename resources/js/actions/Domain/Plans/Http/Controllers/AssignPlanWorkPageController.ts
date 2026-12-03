import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
const AssignPlanWorkPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AssignPlanWorkPageController.url(args, options),
    method: 'post',
})

AssignPlanWorkPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/work',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
AssignPlanWorkPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AssignPlanWorkPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
AssignPlanWorkPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AssignPlanWorkPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
const AssignPlanWorkPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AssignPlanWorkPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
AssignPlanWorkPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AssignPlanWorkPageController.url(args, options),
    method: 'post',
})

AssignPlanWorkPageController.form = AssignPlanWorkPageControllerForm

export default AssignPlanWorkPageController
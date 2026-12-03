import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
const ReassignPlanWorkPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassignPlanWorkPageController.url(args, options),
    method: 'post',
})

ReassignPlanWorkPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/work/reassign',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
ReassignPlanWorkPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReassignPlanWorkPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
ReassignPlanWorkPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReassignPlanWorkPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
const ReassignPlanWorkPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassignPlanWorkPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
ReassignPlanWorkPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReassignPlanWorkPageController.url(args, options),
    method: 'post',
})

ReassignPlanWorkPageController.form = ReassignPlanWorkPageControllerForm

export default ReassignPlanWorkPageController
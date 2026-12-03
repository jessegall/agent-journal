import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
const StartPlanController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartPlanController.url(args, options),
    method: 'post',
})

StartPlanController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
StartPlanController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StartPlanController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
StartPlanController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartPlanController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
const StartPlanControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartPlanController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
StartPlanControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartPlanController.url(args, options),
    method: 'post',
})

StartPlanController.form = StartPlanControllerForm

export default StartPlanController
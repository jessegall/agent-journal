import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
const RequestPlanReviewPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestPlanReviewPageController.url(args, options),
    method: 'post',
})

RequestPlanReviewPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
RequestPlanReviewPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RequestPlanReviewPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
RequestPlanReviewPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestPlanReviewPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
const RequestPlanReviewPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestPlanReviewPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
RequestPlanReviewPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestPlanReviewPageController.url(args, options),
    method: 'post',
})

RequestPlanReviewPageController.form = RequestPlanReviewPageControllerForm

export default RequestPlanReviewPageController
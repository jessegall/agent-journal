import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
const CancelPlanReviewPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelPlanReviewPageController.url(args, options),
    method: 'post',
})

CancelPlanReviewPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
CancelPlanReviewPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CancelPlanReviewPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
CancelPlanReviewPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelPlanReviewPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
const CancelPlanReviewPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelPlanReviewPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
CancelPlanReviewPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelPlanReviewPageController.url(args, options),
    method: 'post',
})

CancelPlanReviewPageController.form = CancelPlanReviewPageControllerForm

export default CancelPlanReviewPageController
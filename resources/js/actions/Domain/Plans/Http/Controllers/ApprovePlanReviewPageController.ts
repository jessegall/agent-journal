import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
const ApprovePlanReviewPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApprovePlanReviewPageController.url(args, options),
    method: 'post',
})

ApprovePlanReviewPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
ApprovePlanReviewPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApprovePlanReviewPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
ApprovePlanReviewPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApprovePlanReviewPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
const ApprovePlanReviewPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApprovePlanReviewPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
ApprovePlanReviewPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApprovePlanReviewPageController.url(args, options),
    method: 'post',
})

ApprovePlanReviewPageController.form = ApprovePlanReviewPageControllerForm

export default ApprovePlanReviewPageController
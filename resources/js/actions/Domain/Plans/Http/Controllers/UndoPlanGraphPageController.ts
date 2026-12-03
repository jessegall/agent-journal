import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
const UndoPlanGraphPageController = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UndoPlanGraphPageController.url(args, options),
    method: 'post',
})

UndoPlanGraphPageController.definition = {
    methods: ["post"],
    url: '/plans/{plan}/graph/undo',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
UndoPlanGraphPageController.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UndoPlanGraphPageController.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
UndoPlanGraphPageController.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UndoPlanGraphPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
const UndoPlanGraphPageControllerForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UndoPlanGraphPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
UndoPlanGraphPageControllerForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UndoPlanGraphPageController.url(args, options),
    method: 'post',
})

UndoPlanGraphPageController.form = UndoPlanGraphPageControllerForm

export default UndoPlanGraphPageController
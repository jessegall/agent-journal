import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
const CancelTaskPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelTaskPageController.url(args, options),
    method: 'post',
})

CancelTaskPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
CancelTaskPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return CancelTaskPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
CancelTaskPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
const CancelTaskPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
CancelTaskPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelTaskPageController.url(args, options),
    method: 'post',
})

CancelTaskPageController.form = CancelTaskPageControllerForm

export default CancelTaskPageController
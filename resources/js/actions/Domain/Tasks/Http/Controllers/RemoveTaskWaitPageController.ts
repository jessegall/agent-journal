import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
const RemoveTaskWaitPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveTaskWaitPageController.url(args, options),
    method: 'post',
})

RemoveTaskWaitPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
RemoveTaskWaitPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RemoveTaskWaitPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
RemoveTaskWaitPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveTaskWaitPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
const RemoveTaskWaitPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveTaskWaitPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
RemoveTaskWaitPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveTaskWaitPageController.url(args, options),
    method: 'post',
})

RemoveTaskWaitPageController.form = RemoveTaskWaitPageControllerForm

export default RemoveTaskWaitPageController
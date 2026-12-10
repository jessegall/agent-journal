import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:20
* @route '/tasks/{task}/waits/remove'
*/
const RemoveTaskDependencyPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveTaskDependencyPageController.url(args, options),
    method: 'post',
})

RemoveTaskDependencyPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:20
* @route '/tasks/{task}/waits/remove'
*/
RemoveTaskDependencyPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RemoveTaskDependencyPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:20
* @route '/tasks/{task}/waits/remove'
*/
RemoveTaskDependencyPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveTaskDependencyPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:20
* @route '/tasks/{task}/waits/remove'
*/
const RemoveTaskDependencyPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveTaskDependencyPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:20
* @route '/tasks/{task}/waits/remove'
*/
RemoveTaskDependencyPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveTaskDependencyPageController.url(args, options),
    method: 'post',
})

RemoveTaskDependencyPageController.form = RemoveTaskDependencyPageControllerForm

export default RemoveTaskDependencyPageController
import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\UpdateTaskStatusController::__invoke
* @see domain/Tasks/src/Http/Controllers/UpdateTaskStatusController.php:28
* @route '/tasks/{task}/status'
*/
const UpdateTaskStatusController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateTaskStatusController.url(args, options),
    method: 'post',
})

UpdateTaskStatusController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/status',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\UpdateTaskStatusController::__invoke
* @see domain/Tasks/src/Http/Controllers/UpdateTaskStatusController.php:28
* @route '/tasks/{task}/status'
*/
UpdateTaskStatusController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateTaskStatusController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\UpdateTaskStatusController::__invoke
* @see domain/Tasks/src/Http/Controllers/UpdateTaskStatusController.php:28
* @route '/tasks/{task}/status'
*/
UpdateTaskStatusController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateTaskStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\UpdateTaskStatusController::__invoke
* @see domain/Tasks/src/Http/Controllers/UpdateTaskStatusController.php:28
* @route '/tasks/{task}/status'
*/
const UpdateTaskStatusControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateTaskStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\UpdateTaskStatusController::__invoke
* @see domain/Tasks/src/Http/Controllers/UpdateTaskStatusController.php:28
* @route '/tasks/{task}/status'
*/
UpdateTaskStatusControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateTaskStatusController.url(args, options),
    method: 'post',
})

UpdateTaskStatusController.form = UpdateTaskStatusControllerForm

export default UpdateTaskStatusController
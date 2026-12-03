import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\AddTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskWaitPageController.php:17
* @route '/tasks/{task}/waits'
*/
const AddTaskWaitPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddTaskWaitPageController.url(args, options),
    method: 'post',
})

AddTaskWaitPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskWaitPageController.php:17
* @route '/tasks/{task}/waits'
*/
AddTaskWaitPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AddTaskWaitPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskWaitPageController.php:17
* @route '/tasks/{task}/waits'
*/
AddTaskWaitPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddTaskWaitPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskWaitPageController.php:17
* @route '/tasks/{task}/waits'
*/
const AddTaskWaitPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AddTaskWaitPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskWaitPageController.php:17
* @route '/tasks/{task}/waits'
*/
AddTaskWaitPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AddTaskWaitPageController.url(args, options),
    method: 'post',
})

AddTaskWaitPageController.form = AddTaskWaitPageControllerForm

export default AddTaskWaitPageController
import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
const AddTaskDependencyPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddTaskDependencyPageController.url(args, options),
    method: 'post',
})

AddTaskDependencyPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
AddTaskDependencyPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AddTaskDependencyPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
AddTaskDependencyPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddTaskDependencyPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
const AddTaskDependencyPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AddTaskDependencyPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
AddTaskDependencyPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AddTaskDependencyPageController.url(args, options),
    method: 'post',
})

AddTaskDependencyPageController.form = AddTaskDependencyPageControllerForm

export default AddTaskDependencyPageController
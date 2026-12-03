import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
const StartTaskPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartTaskPageController.url(args, options),
    method: 'post',
})

StartTaskPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
StartTaskPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StartTaskPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
StartTaskPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
const StartTaskPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
StartTaskPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartTaskPageController.url(args, options),
    method: 'post',
})

StartTaskPageController.form = StartTaskPageControllerForm

export default StartTaskPageController
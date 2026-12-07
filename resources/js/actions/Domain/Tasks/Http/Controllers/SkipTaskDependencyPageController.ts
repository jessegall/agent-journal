import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
const SkipTaskDependencyPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SkipTaskDependencyPageController.url(args, options),
    method: 'post',
})

SkipTaskDependencyPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits/skip',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
SkipTaskDependencyPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SkipTaskDependencyPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
SkipTaskDependencyPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SkipTaskDependencyPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
const SkipTaskDependencyPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SkipTaskDependencyPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
SkipTaskDependencyPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SkipTaskDependencyPageController.url(args, options),
    method: 'post',
})

SkipTaskDependencyPageController.form = SkipTaskDependencyPageControllerForm

export default SkipTaskDependencyPageController
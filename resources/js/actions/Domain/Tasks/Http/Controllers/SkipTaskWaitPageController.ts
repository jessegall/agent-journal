import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
const SkipTaskWaitPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SkipTaskWaitPageController.url(args, options),
    method: 'post',
})

SkipTaskWaitPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits/skip',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
SkipTaskWaitPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SkipTaskWaitPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
SkipTaskWaitPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SkipTaskWaitPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
const SkipTaskWaitPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SkipTaskWaitPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskWaitPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskWaitPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
SkipTaskWaitPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SkipTaskWaitPageController.url(args, options),
    method: 'post',
})

SkipTaskWaitPageController.form = SkipTaskWaitPageControllerForm

export default SkipTaskWaitPageController
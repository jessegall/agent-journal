import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
const FinishTaskPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FinishTaskPageController.url(args, options),
    method: 'post',
})

FinishTaskPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
FinishTaskPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return FinishTaskPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
FinishTaskPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FinishTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
const FinishTaskPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: FinishTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
FinishTaskPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: FinishTaskPageController.url(args, options),
    method: 'post',
})

FinishTaskPageController.form = FinishTaskPageControllerForm

export default FinishTaskPageController
import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
const BlockTaskPageController = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: BlockTaskPageController.url(args, options),
    method: 'post',
})

BlockTaskPageController.definition = {
    methods: ["post"],
    url: '/tasks/{task}/block',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
BlockTaskPageController.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return BlockTaskPageController.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
BlockTaskPageController.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: BlockTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
const BlockTaskPageControllerForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: BlockTaskPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
BlockTaskPageControllerForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: BlockTaskPageController.url(args, options),
    method: 'post',
})

BlockTaskPageController.form = BlockTaskPageControllerForm

export default BlockTaskPageController
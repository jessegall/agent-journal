import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
const RemoveProjectWorktreeController = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveProjectWorktreeController.url(args, options),
    method: 'delete',
})

RemoveProjectWorktreeController.definition = {
    methods: ["delete"],
    url: '/connections/worktrees/{tree}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
RemoveProjectWorktreeController.url = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tree: args }
    }

    if (Array.isArray(args)) {
        args = {
            tree: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tree: args.tree,
    }

    return RemoveProjectWorktreeController.definition.url
            .replace('{tree}', parsedArgs.tree.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
RemoveProjectWorktreeController.delete = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveProjectWorktreeController.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
const RemoveProjectWorktreeControllerForm = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveProjectWorktreeController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
RemoveProjectWorktreeControllerForm.delete = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveProjectWorktreeController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RemoveProjectWorktreeController.form = RemoveProjectWorktreeControllerForm

export default RemoveProjectWorktreeController
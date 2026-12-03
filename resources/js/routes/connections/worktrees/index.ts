import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
export const remove = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

remove.definition = {
    methods: ["delete"],
    url: '/connections/worktrees/{tree}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
remove.url = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return remove.definition.url
            .replace('{tree}', parsedArgs.tree.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
remove.delete = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/worktrees/{tree}'
*/
const removeForm = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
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
removeForm.delete = (args: { tree: string | number } | [tree: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

remove.form = removeForm

const worktrees = {
    remove: Object.assign(remove, remove),
}

export default worktrees
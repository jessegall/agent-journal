import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
export const remove = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

remove.definition = {
    methods: ["delete"],
    url: '/connections/projects/{project}/worktrees/{tree}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
remove.url = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            project: args[0],
            tree: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
        tree: args.tree,
    }

    return remove.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{tree}', parsedArgs.tree.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
remove.delete = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
const removeForm = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
removeForm.delete = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
const RemoveProjectWorktreeController = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveProjectWorktreeController.url(args, options),
    method: 'delete',
})

RemoveProjectWorktreeController.definition = {
    methods: ["delete"],
    url: '/connections/projects/{project}/worktrees/{tree}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
RemoveProjectWorktreeController.url = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions) => {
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

    return RemoveProjectWorktreeController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{tree}', parsedArgs.tree.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
RemoveProjectWorktreeController.delete = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveProjectWorktreeController.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectWorktreeController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectWorktreeController.php:19
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
const RemoveProjectWorktreeControllerForm = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @route '/connections/projects/{project}/worktrees/{tree}'
*/
RemoveProjectWorktreeControllerForm.delete = (args: { project: string | number, tree: string | number } | [project: string | number, tree: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
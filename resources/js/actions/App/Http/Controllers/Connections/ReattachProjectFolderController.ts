import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
const ReattachProjectFolderController = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReattachProjectFolderController.url(args, options),
    method: 'post',
})

ReattachProjectFolderController.definition = {
    methods: ["post"],
    url: '/connections/projects/{project}/reattach',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
ReattachProjectFolderController.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
    }

    return ReattachProjectFolderController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
ReattachProjectFolderController.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReattachProjectFolderController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
const ReattachProjectFolderControllerForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReattachProjectFolderController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
ReattachProjectFolderControllerForm.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReattachProjectFolderController.url(args, options),
    method: 'post',
})

ReattachProjectFolderController.form = ReattachProjectFolderControllerForm

export default ReattachProjectFolderController
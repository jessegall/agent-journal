import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import folderAttemptsB60113 from './folder-attempts'
import agents from './agents'
/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
export const githubRepositories = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: githubRepositories.url(options),
    method: 'get',
})

githubRepositories.definition = {
    methods: ["get","head"],
    url: '/connections/projects/github-repositories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
githubRepositories.url = (options?: RouteQueryOptions) => {
    return githubRepositories.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
githubRepositories.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: githubRepositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
githubRepositories.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: githubRepositories.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
const githubRepositoriesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubRepositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
githubRepositoriesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubRepositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\GithubRepositoriesController::__invoke
* @see app/Http/Controllers/Connections/GithubRepositoriesController.php:20
* @route '/connections/projects/github-repositories'
*/
githubRepositoriesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubRepositories.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

githubRepositories.form = githubRepositoriesForm

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
export const folderAttempts = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: folderAttempts.url(options),
    method: 'post',
})

folderAttempts.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-attempts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
folderAttempts.url = (options?: RouteQueryOptions) => {
    return folderAttempts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
folderAttempts.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: folderAttempts.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
const folderAttemptsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: folderAttempts.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
folderAttemptsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: folderAttempts.url(options),
    method: 'post',
})

folderAttempts.form = folderAttemptsForm

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

connect.definition = {
    methods: ["post"],
    url: '/connections/projects/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
const connectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: connect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConnectProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ConnectProjectFolderController.php:21
* @route '/connections/projects/connect'
*/
connectForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: connect.url(options),
    method: 'post',
})

connect.form = connectForm

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
export const remove = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

remove.definition = {
    methods: ["delete"],
    url: '/connections/projects/{project}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
remove.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return remove.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
remove.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
const removeForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
removeForm.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

remove.form = removeForm

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
export const reattach = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reattach.url(args, options),
    method: 'post',
})

reattach.definition = {
    methods: ["post"],
    url: '/connections/projects/{project}/reattach',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
reattach.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return reattach.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
reattach.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reattach.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
const reattachForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reattach.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ReattachProjectFolderController::__invoke
* @see app/Http/Controllers/Connections/ReattachProjectFolderController.php:19
* @route '/connections/projects/{project}/reattach'
*/
reattachForm.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reattach.url(args, options),
    method: 'post',
})

reattach.form = reattachForm

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
export const folderScript = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folderScript.url(args, options),
    method: 'get',
})

folderScript.definition = {
    methods: ["get","head"],
    url: '/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
folderScript.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return folderScript.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
folderScript.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folderScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
folderScript.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: folderScript.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
const folderScriptForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: folderScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
folderScriptForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: folderScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:18
* @route '/{code}.sh'
*/
folderScriptForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: folderScript.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

folderScript.form = folderScriptForm

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
export const folderReports = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: folderReports.url(options),
    method: 'post',
})

folderReports.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-reports',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
folderReports.url = (options?: RouteQueryOptions) => {
    return folderReports.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
folderReports.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: folderReports.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
const folderReportsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: folderReports.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
folderReportsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: folderReports.url(options),
    method: 'post',
})

folderReports.form = folderReportsForm

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
export const folderReportStatus = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folderReportStatus.url(options),
    method: 'get',
})

folderReportStatus.definition = {
    methods: ["get","head"],
    url: '/connections/projects/folder-report-status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
folderReportStatus.url = (options?: RouteQueryOptions) => {
    return folderReportStatus.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
folderReportStatus.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folderReportStatus.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
folderReportStatus.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: folderReportStatus.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
const folderReportStatusForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: folderReportStatus.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
folderReportStatusForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: folderReportStatus.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
folderReportStatusForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: folderReportStatus.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

folderReportStatus.form = folderReportStatusForm

const projects = {
    githubRepositories: Object.assign(githubRepositories, githubRepositories),
    folderAttempts: Object.assign(folderAttempts, folderAttemptsB60113),
    connect: Object.assign(connect, connect),
    agents: Object.assign(agents, agents),
    remove: Object.assign(remove, remove),
    reattach: Object.assign(reattach, reattach),
    folderScript: Object.assign(folderScript, folderScript),
    folderReports: Object.assign(folderReports, folderReports),
    folderReportStatus: Object.assign(folderReportStatus, folderReportStatus),
}

export default projects
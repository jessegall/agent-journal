import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import bundles from './bundles'
import newMethod from './new'
import agents from './agents'
import checkouts from './checkouts'
import transfers from './transfers'
import linkAgents from './link-agents'
/**
* @see \Domain\Projects\Http\Controllers\StartProjectDockerController::__invoke
* @route '/projects/docker'
*/
export const docker = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: docker.url(options),
    method: 'post',
})

docker.definition = {
    methods: ["post"],
    url: '/projects/docker',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\StartProjectDockerController::__invoke
* @route '/projects/docker'
*/
docker.url = (options?: RouteQueryOptions) => {
    return docker.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StartProjectDockerController::__invoke
* @route '/projects/docker'
*/
docker.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: docker.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
export const new_chat = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: new_chat.url(args, options),
    method: 'get',
})

new_chat.definition = {
    methods: ["get","head"],
    url: '/projects/{project}/new-chat',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
new_chat.url = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { project: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: typeof args.project === 'object'
        ? args.project.id
        : args.project,
    }

    return new_chat.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
new_chat.get = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: new_chat.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\OpenProjectChatController::__invoke
* @route '/projects/{project}/new-chat'
*/
new_chat.head = (args: { project: string | { id: string } } | [project: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: new_chat.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @route '/projects/{project}/link'
*/
export const link = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: link.url(args, options),
    method: 'post',
})

link.definition = {
    methods: ["post"],
    url: '/projects/{project}/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @route '/projects/{project}/link'
*/
link.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return link.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @route '/projects/{project}/link'
*/
link.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: link.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\LinkProjectFolderController::__invoke
* @route '/projects/link'
*/
export const linkFolder = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: linkFolder.url(options),
    method: 'post',
})

linkFolder.definition = {
    methods: ["post"],
    url: '/projects/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\LinkProjectFolderController::__invoke
* @route '/projects/link'
*/
linkFolder.url = (options?: RouteQueryOptions) => {
    return linkFolder.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\LinkProjectFolderController::__invoke
* @route '/projects/link'
*/
linkFolder.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: linkFolder.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderFilesKeyController::__invoke
* @route '/projects/link/files'
*/
export const linkFiles = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: linkFiles.url(options),
    method: 'post',
})

linkFiles.definition = {
    methods: ["post"],
    url: '/projects/link/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderFilesKeyController::__invoke
* @route '/projects/link/files'
*/
linkFiles.url = (options?: RouteQueryOptions) => {
    return linkFiles.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderFilesKeyController::__invoke
* @route '/projects/link/files'
*/
linkFiles.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: linkFiles.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/unused-files'
*/
export const unusedFiles = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: unusedFiles.url(options),
    method: 'get',
})

unusedFiles.definition = {
    methods: ["get","head"],
    url: '/projects/unused-files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/unused-files'
*/
unusedFiles.url = (options?: RouteQueryOptions) => {
    return unusedFiles.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/unused-files'
*/
unusedFiles.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: unusedFiles.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/unused-files'
*/
unusedFiles.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: unusedFiles.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/deleted'
*/
export const deleted = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: deleted.url(options),
    method: 'get',
})

deleted.definition = {
    methods: ["get","head"],
    url: '/projects/deleted',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/deleted'
*/
deleted.url = (options?: RouteQueryOptions) => {
    return deleted.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/deleted'
*/
deleted.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: deleted.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/deleted'
*/
deleted.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: deleted.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}'
*/
export const show = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}'
*/
show.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}'
*/
show.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}'
*/
show.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const projects = {
    bundles: Object.assign(bundles, bundles),
    docker: Object.assign(docker, docker),
    new_chat: Object.assign(new_chat, new_chat),
    new: Object.assign(newMethod, newMethod),
    link: Object.assign(link, link),
    agents: Object.assign(agents, agents),
    checkouts: Object.assign(checkouts, checkouts),
    linkFolder: Object.assign(linkFolder, linkFolder),
    transfers: Object.assign(transfers, transfers),
    linkAgents: Object.assign(linkAgents, linkAgents),
    linkFiles: Object.assign(linkFiles, linkFiles),
    index: Object.assign(index, index),
    unusedFiles: Object.assign(unusedFiles, unusedFiles),
    deleted: Object.assign(deleted, deleted),
    show: Object.assign(show, show),
}

export default projects
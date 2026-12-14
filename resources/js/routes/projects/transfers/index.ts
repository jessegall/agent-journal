import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CreateProjectTransferController::__invoke
* @route '/projects/transfers'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/projects/transfers',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectTransferController::__invoke
* @route '/projects/transfers'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectTransferController::__invoke
* @route '/projects/transfers'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
export const show = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/projects/transfers/{transfer}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
show.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return show.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
show.get = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
show.head = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\ApplyProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
export const files = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: files.url(args, options),
    method: 'post',
})

files.definition = {
    methods: ["post"],
    url: '/projects/transfers/{transfer}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\ApplyProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
files.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return files.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ApplyProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
files.post = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: files.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
export const download = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

download.definition = {
    methods: ["get","head"],
    url: '/projects/transfers/{transfer}/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
download.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return download.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
download.get = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
download.head = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\CompleteProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/done'
*/
export const done = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: done.url(args, options),
    method: 'post',
})

done.definition = {
    methods: ["post"],
    url: '/projects/transfers/{transfer}/done',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CompleteProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/done'
*/
done.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return done.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CompleteProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/done'
*/
done.post = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: done.url(args, options),
    method: 'post',
})

const transfers = {
    store: Object.assign(store, store),
    show: Object.assign(show, show),
    files: Object.assign(files, files),
    download: Object.assign(download, download),
    done: Object.assign(done, done),
}

export default transfers
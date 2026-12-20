import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\TakeFolderWorkController::__invoke
* @route '/folder-work/next'
*/
export const next = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: next.url(options),
    method: 'post',
})

next.definition = {
    methods: ["post"],
    url: '/folder-work/next',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderWorkController::__invoke
* @route '/folder-work/next'
*/
next.url = (options?: RouteQueryOptions) => {
    return next.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderWorkController::__invoke
* @route '/folder-work/next'
*/
next.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: next.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\KeepFolderWorkOutputController::__invoke
* @route '/folder-work/{work}/output'
*/
export const output = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: output.url(args, options),
    method: 'post',
})

output.definition = {
    methods: ["post"],
    url: '/folder-work/{work}/output',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\KeepFolderWorkOutputController::__invoke
* @route '/folder-work/{work}/output'
*/
output.url = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { work: args }
    }

    if (Array.isArray(args)) {
        args = {
            work: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        work: args.work,
    }

    return output.definition.url
            .replace('{work}', parsedArgs.work.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\KeepFolderWorkOutputController::__invoke
* @route '/folder-work/{work}/output'
*/
output.post = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: output.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\EndFolderWorkController::__invoke
* @route '/folder-work/{work}/end'
*/
export const end = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(args, options),
    method: 'post',
})

end.definition = {
    methods: ["post"],
    url: '/folder-work/{work}/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\EndFolderWorkController::__invoke
* @route '/folder-work/{work}/end'
*/
end.url = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { work: args }
    }

    if (Array.isArray(args)) {
        args = {
            work: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        work: args.work,
    }

    return end.definition.url
            .replace('{work}', parsedArgs.work.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\EndFolderWorkController::__invoke
* @route '/folder-work/{work}/end'
*/
end.post = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(args, options),
    method: 'post',
})

const folderWork = {
    next: Object.assign(next, next),
    output: Object.assign(output, output),
    end: Object.assign(end, end),
}

export default folderWork
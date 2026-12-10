import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/memories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:38
* @route '/memories'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
export const show = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/memories/{memory}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
show.url = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { memory: args }
    }

    if (Array.isArray(args)) {
        args = {
            memory: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        memory: args.memory,
    }

    return show.definition.url
            .replace('{memory}', parsedArgs.memory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
show.get = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
show.head = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
const showForm = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
showForm.get = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:38
* @route '/memories/{memory}'
*/
showForm.head = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const memories = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default memories
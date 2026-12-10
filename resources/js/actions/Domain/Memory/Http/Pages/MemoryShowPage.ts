import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
const MemoryShowPage = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MemoryShowPage.url(args, options),
    method: 'get',
})

MemoryShowPage.definition = {
    methods: ["get","head"],
    url: '/memories/{memory}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
MemoryShowPage.url = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return MemoryShowPage.definition.url
            .replace('{memory}', parsedArgs.memory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
MemoryShowPage.get = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MemoryShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
MemoryShowPage.head = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: MemoryShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
const MemoryShowPageForm = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MemoryShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
MemoryShowPageForm.get = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MemoryShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryShowPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryShowPage.php:30
* @route '/memories/{memory}'
*/
MemoryShowPageForm.head = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MemoryShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

MemoryShowPage.form = MemoryShowPageForm

export default MemoryShowPage
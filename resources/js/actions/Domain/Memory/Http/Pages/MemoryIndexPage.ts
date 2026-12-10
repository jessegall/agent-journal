import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
const MemoryIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MemoryIndexPage.url(options),
    method: 'get',
})

MemoryIndexPage.definition = {
    methods: ["get","head"],
    url: '/memories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
MemoryIndexPage.url = (options?: RouteQueryOptions) => {
    return MemoryIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
MemoryIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MemoryIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
MemoryIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: MemoryIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
const MemoryIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MemoryIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
MemoryIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MemoryIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Memory\Http\Pages\MemoryIndexPage::__invoke
* @see domain/Memory/src/Http/Pages/MemoryIndexPage.php:30
* @route '/memories'
*/
MemoryIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MemoryIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

MemoryIndexPage.form = MemoryIndexPageForm

export default MemoryIndexPage
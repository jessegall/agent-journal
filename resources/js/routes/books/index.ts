import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import pages from './pages'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}'
*/
export const show = (args: { book: string | number } | [book: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/books/{book}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}'
*/
show.url = (args: { book: string | number } | [book: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { book: args }
    }

    if (Array.isArray(args)) {
        args = {
            book: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        book: args.book,
    }

    return show.definition.url
            .replace('{book}', parsedArgs.book.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}'
*/
show.get = (args: { book: string | number } | [book: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}'
*/
show.head = (args: { book: string | number } | [book: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const books = {
    show: Object.assign(show, show),
    pages: Object.assign(pages, pages),
}

export default books
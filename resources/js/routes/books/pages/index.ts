import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}'
*/
export const show = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/books/{book}/pages/{page}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}'
*/
show.url = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            book: args[0],
            page: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        book: args.book,
        page: args.page,
    }

    return show.definition.url
            .replace('{book}', parsedArgs.book.toString())
            .replace('{page}', parsedArgs.page.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}'
*/
show.get = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}'
*/
show.head = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/comments'
*/
export const comments = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

comments.definition = {
    methods: ["get","head"],
    url: '/books/{book}/pages/{page}/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/comments'
*/
comments.url = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            book: args[0],
            page: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        book: args.book,
        page: args.page,
    }

    return comments.definition.url
            .replace('{book}', parsedArgs.book.toString())
            .replace('{page}', parsedArgs.page.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/comments'
*/
comments.get = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/comments'
*/
comments.head = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: comments.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/history'
*/
export const history = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(args, options),
    method: 'get',
})

history.definition = {
    methods: ["get","head"],
    url: '/books/{book}/pages/{page}/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/history'
*/
history.url = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            book: args[0],
            page: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        book: args.book,
        page: args.page,
    }

    return history.definition.url
            .replace('{book}', parsedArgs.book.toString())
            .replace('{page}', parsedArgs.page.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/history'
*/
history.get = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/history'
*/
history.head = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: history.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/revisions/{revision}'
*/
export const revision = (args: { book: string | number, page: string | number, revision: string | number } | [book: string | number, page: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

revision.definition = {
    methods: ["get","head"],
    url: '/books/{book}/pages/{page}/revisions/{revision}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/revisions/{revision}'
*/
revision.url = (args: { book: string | number, page: string | number, revision: string | number } | [book: string | number, page: string | number, revision: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            book: args[0],
            page: args[1],
            revision: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        book: args.book,
        page: args.page,
        revision: args.revision,
    }

    return revision.definition.url
            .replace('{book}', parsedArgs.book.toString())
            .replace('{page}', parsedArgs.page.toString())
            .replace('{revision}', parsedArgs.revision.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/revisions/{revision}'
*/
revision.get = (args: { book: string | number, page: string | number, revision: string | number } | [book: string | number, page: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/revisions/{revision}'
*/
revision.head = (args: { book: string | number, page: string | number, revision: string | number } | [book: string | number, page: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: revision.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/edit'
*/
export const edit = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/books/{book}/pages/{page}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/edit'
*/
edit.url = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            book: args[0],
            page: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        book: args.book,
        page: args.page,
    }

    return edit.definition.url
            .replace('{book}', parsedArgs.book.toString())
            .replace('{page}', parsedArgs.page.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/edit'
*/
edit.get = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/books/{book}/pages/{page}/edit'
*/
edit.head = (args: { book: string | number, page: string | number } | [book: string | number, page: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

const pages = {
    show: Object.assign(show, show),
    comments: Object.assign(comments, comments),
    history: Object.assign(history, history),
    revision: Object.assign(revision, revision),
    edit: Object.assign(edit, edit),
}

export default pages
import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentsIndexPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentsIndexPage.php:30
* @route '/comments'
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
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
export const show = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/comments/{comment}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
show.url = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { comment: args }
    }

    if (Array.isArray(args)) {
        args = {
            comment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        comment: args.comment,
    }

    return show.definition.url
            .replace('{comment}', parsedArgs.comment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
show.get = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
show.head = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
const showForm = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
showForm.get = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:30
* @route '/comments/{comment}'
*/
showForm.head = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const comments = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default comments
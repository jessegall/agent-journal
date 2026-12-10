import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
const CommentShowPage = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CommentShowPage.url(args, options),
    method: 'get',
})

CommentShowPage.definition = {
    methods: ["get","head"],
    url: '/comments/{comment}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
CommentShowPage.url = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CommentShowPage.definition.url
            .replace('{comment}', parsedArgs.comment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
CommentShowPage.get = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CommentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
CommentShowPage.head = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CommentShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
const CommentShowPageForm = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
CommentShowPageForm.get = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Pages\CommentShowPage::__invoke
* @see domain/Comments/src/Http/Pages/CommentShowPage.php:38
* @route '/comments/{comment}'
*/
CommentShowPageForm.head = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CommentShowPage.form = CommentShowPageForm

export default CommentShowPage
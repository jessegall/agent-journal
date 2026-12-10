import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/questions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionsIndexPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionsIndexPage.php:30
* @route '/questions'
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
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
export const show = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/questions/{question}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
show.url = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { question: args }
    }

    if (Array.isArray(args)) {
        args = {
            question: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        question: args.question,
    }

    return show.definition.url
            .replace('{question}', parsedArgs.question.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
show.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
show.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
const showForm = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
showForm.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Questions\Http\Pages\QuestionShowPage::__invoke
* @see domain/Questions/src/Http/Pages/QuestionShowPage.php:30
* @route '/questions/{question}'
*/
showForm.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const questions = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default questions
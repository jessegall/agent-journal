import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\NewScriptController::__invoke
* @route '/scripts/new'
*/
const NewScriptController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: NewScriptController.url(options),
    method: 'post',
})

NewScriptController.definition = {
    methods: ["post"],
    url: '/scripts/new',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\NewScriptController::__invoke
* @route '/scripts/new'
*/
NewScriptController.url = (options?: RouteQueryOptions) => {
    return NewScriptController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\NewScriptController::__invoke
* @route '/scripts/new'
*/
NewScriptController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: NewScriptController.url(options),
    method: 'post',
})

export default NewScriptController
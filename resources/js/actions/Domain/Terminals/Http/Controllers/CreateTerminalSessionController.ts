import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
const CreateTerminalSessionController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateTerminalSessionController.url(options),
    method: 'post',
})

CreateTerminalSessionController.definition = {
    methods: ["post"],
    url: '/terminal/sessions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
CreateTerminalSessionController.url = (options?: RouteQueryOptions) => {
    return CreateTerminalSessionController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
CreateTerminalSessionController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateTerminalSessionController.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
const CreateTerminalSessionControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateTerminalSessionController.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\CreateTerminalSessionController::__invoke
* @see domain/Terminals/src/Http/Controllers/CreateTerminalSessionController.php:25
* @route '/terminal/sessions'
*/
CreateTerminalSessionControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateTerminalSessionController.url(options),
    method: 'post',
})

CreateTerminalSessionController.form = CreateTerminalSessionControllerForm

export default CreateTerminalSessionController
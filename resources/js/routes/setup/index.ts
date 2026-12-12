import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
import nameC96a91 from './name'
import email85aaee from './email'
import security176da1 from './security'
import scan195c99 from './scan'
import accountsDb024e from './accounts'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connect.url(options),
    method: 'get',
})

connect.definition = {
    methods: ["get","head"],
    url: '/setup/connect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
connect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
connect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
export const folder = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folder.url(options),
    method: 'get',
})

folder.definition = {
    methods: ["get","head"],
    url: '/setup/folder',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
folder.url = (options?: RouteQueryOptions) => {
    return folder.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
folder.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folder.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
folder.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: folder.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
export const local = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: local.url(options),
    method: 'get',
})

local.definition = {
    methods: ["get","head"],
    url: '/setup/local',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
local.url = (options?: RouteQueryOptions) => {
    return local.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
local.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: local.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
local.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: local.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
export const connected = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connected.url(options),
    method: 'get',
})

connected.definition = {
    methods: ["get","head"],
    url: '/setup/connected',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
connected.url = (options?: RouteQueryOptions) => {
    return connected.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
connected.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connected.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
connected.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connected.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
export const ready = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ready.url(options),
    method: 'get',
})

ready.definition = {
    methods: ["get","head"],
    url: '/setup/ready',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
ready.url = (options?: RouteQueryOptions) => {
    return ready.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
ready.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ready.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
ready.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ready.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
export const github = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: github.url(options),
    method: 'get',
})

github.definition = {
    methods: ["get","head"],
    url: '/setup/github',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
github.url = (options?: RouteQueryOptions) => {
    return github.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
github.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: github.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
github.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: github.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
export const name = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: name.url(options),
    method: 'get',
})

name.definition = {
    methods: ["get","head"],
    url: '/setup/name',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
name.url = (options?: RouteQueryOptions) => {
    return name.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
name.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: name.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
name.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: name.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
export const email = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: email.url(options),
    method: 'get',
})

email.definition = {
    methods: ["get","head"],
    url: '/setup/email',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
email.url = (options?: RouteQueryOptions) => {
    return email.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
email.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: email.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
email.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: email.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
export const password = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: password.url(options),
    method: 'get',
})

password.definition = {
    methods: ["get","head"],
    url: '/setup/password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
password.url = (options?: RouteQueryOptions) => {
    return password.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
password.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: password.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
password.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: password.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see Http/Controllers/Setup/CreateFirstUserController.php:32
* @route '/setup'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see Http/Controllers/Setup/CreateFirstUserController.php:32
* @route '/setup'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see Http/Controllers/Setup/CreateFirstUserController.php:32
* @route '/setup'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
export const security = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: security.url(options),
    method: 'get',
})

security.definition = {
    methods: ["get","head"],
    url: '/setup/security',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
security.url = (options?: RouteQueryOptions) => {
    return security.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
security.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: security.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
security.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: security.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
export const scan = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: scan.url(options),
    method: 'get',
})

scan.definition = {
    methods: ["get","head"],
    url: '/setup/scan',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
scan.url = (options?: RouteQueryOptions) => {
    return scan.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
scan.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: scan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
scan.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: scan.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
export const codes = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: codes.url(options),
    method: 'get',
})

codes.definition = {
    methods: ["get","head"],
    url: '/setup/codes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
codes.url = (options?: RouteQueryOptions) => {
    return codes.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
codes.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: codes.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
codes.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: codes.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
export const done = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: done.url(options),
    method: 'get',
})

done.definition = {
    methods: ["get","head"],
    url: '/setup/done',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
done.url = (options?: RouteQueryOptions) => {
    return done.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
done.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: done.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
done.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: done.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
export const accounts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: accounts.url(options),
    method: 'get',
})

accounts.definition = {
    methods: ["get","head"],
    url: '/setup/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
accounts.url = (options?: RouteQueryOptions) => {
    return accounts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
accounts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: accounts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
accounts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: accounts.url(options),
    method: 'head',
})

const setup = {
    name: Object.assign(name, nameC96a91),
    email: Object.assign(email, email85aaee),
    password: Object.assign(password, password),
    store: Object.assign(store, store),
    security: Object.assign(security, security176da1),
    scan: Object.assign(scan, scan195c99),
    codes: Object.assign(codes, codes),
    done: Object.assign(done, done),
    accounts: Object.assign(accounts, accountsDb024e),
}

export default setup
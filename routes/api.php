<?php

use App\Http\Controllers\Api\V1\Admin\AuthAuditLogController;
use App\Http\Controllers\Api\V1\Admin\MenuController;
use App\Http\Controllers\Api\V1\Admin\PermissionController;
use App\Http\Controllers\Api\V1\Admin\RoleAuthorizationLimitController;
use App\Http\Controllers\Api\V1\Admin\RoleController;
use App\Http\Controllers\Api\V1\Admin\UserBranchAssignmentController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Admin\UserPermissionAssignmentController;
use App\Http\Controllers\Api\V1\Admin\UserRoleAssignmentController;
use App\Http\Controllers\Api\V1\Auth\JwksController;
use App\Http\Controllers\Api\V1\Auth\CurrentUserController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutAllController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\OwnPasswordController;
use App\Http\Controllers\Api\V1\Auth\RefreshController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Middleware\Api\AssignRequestId;
use App\Http\Middleware\Api\AuthenticateAccessToken;
use App\Http\Middleware\Api\RequireAuthPermission;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(AssignRequestId::class)
    ->group(function (): void {
        Route::get('/health', HealthController::class)->name('api.v1.health');
        Route::post('/auth/login', LoginController::class)
            ->middleware('throttle:auth-login')
            ->name('api.v1.auth.login');
        Route::get('/auth/jwks', JwksController::class)->name('api.v1.auth.jwks');
        Route::post('/auth/refresh', RefreshController::class)
            ->middleware('throttle:auth-refresh')
            ->name('api.v1.auth.refresh');
        Route::post('/auth/logout', LogoutController::class)
            ->name('api.v1.auth.logout');
        Route::post('/auth/logout/all', LogoutAllController::class)
            ->name('api.v1.auth.logout_all');

        Route::middleware(AuthenticateAccessToken::class)->group(function (): void {
            Route::get('/auth/me', CurrentUserController::class)
                ->name('api.v1.auth.me');
            Route::patch('/auth/password', OwnPasswordController::class)
                ->name('api.v1.auth.password.change');
            Route::get('/menus', [MenuController::class, 'index'])
                ->name('api.v1.menus.index');
            Route::get('/admin/menus', [MenuController::class, 'adminIndex'])
                ->middleware(RequireAuthPermission::class.':menus.view')
                ->name('api.v1.admin.menus.index');
            Route::post('/admin/menus', [MenuController::class, 'store'])
                ->middleware(RequireAuthPermission::class.':menus.manage')
                ->name('api.v1.admin.menus.store');
            Route::put('/admin/menus/{menu}', [MenuController::class, 'update'])
                ->whereNumber('menu')
                ->middleware(RequireAuthPermission::class.':menus.manage')
                ->name('api.v1.admin.menus.update');
            Route::put('/admin/menus/{menu}/permissions', [MenuController::class, 'replacePermissions'])
                ->whereNumber('menu')
                ->middleware(RequireAuthPermission::class.':permissions.assign')
                ->name('api.v1.admin.menus.permissions.replace');
            Route::get('/audit-logs', [AuthAuditLogController::class, 'index'])
                ->middleware(RequireAuthPermission::class.':audit.view')
                ->name('api.v1.audit_logs.index');
            Route::get('/audit-actors', [AuthAuditLogController::class, 'actors'])
                ->middleware(RequireAuthPermission::class.':audit.view')
                ->name('api.v1.audit_actors.index');
            Route::get('/roles', [RoleController::class, 'index'])
                ->middleware(RequireAuthPermission::class.':roles.view')
                ->name('api.v1.roles.index');
            Route::get('/roles/options', [RoleController::class, 'options'])
                ->middleware(RequireAuthPermission::class.':roles.view')
                ->name('api.v1.roles.options');
            Route::get('/permissions', [PermissionController::class, 'index'])
                ->middleware(RequireAuthPermission::class.':permissions.view')
                ->name('api.v1.permissions.index');
            Route::post('/roles', [RoleController::class, 'store'])
                ->middleware(RequireAuthPermission::class.':roles.create')
                ->name('api.v1.roles.store');
            Route::put('/roles/{role}', [RoleController::class, 'update'])
                ->whereNumber('role')
                ->middleware(RequireAuthPermission::class.':roles.update')
                ->name('api.v1.roles.update');
            Route::patch('/roles/{role}/activate', [RoleController::class, 'activate'])
                ->whereNumber('role')
                ->middleware(RequireAuthPermission::class.':roles.activate')
                ->name('api.v1.roles.activate');
            Route::patch('/roles/{role}/deactivate', [RoleController::class, 'deactivate'])
                ->whereNumber('role')
                ->middleware(RequireAuthPermission::class.':roles.deactivate')
                ->name('api.v1.roles.deactivate');
            Route::get('/roles/{role}/permissions', [RoleController::class, 'permissions'])
                ->whereNumber('role')
                ->middleware(RequireAuthPermission::class.':roles.view')
                ->name('api.v1.roles.permissions.show');
            Route::put('/roles/{role}/permissions', [RoleController::class, 'replacePermissions'])
                ->whereNumber('role')
                ->middleware(RequireAuthPermission::class.':permissions.assign')
                ->name('api.v1.roles.permissions.replace');
            Route::get('/roles/authorization-limits', [RoleAuthorizationLimitController::class, 'index'])
                ->middleware(RequireAuthPermission::class.':roles.view')
                ->name('api.v1.roles.authorization_limits.index');
            Route::put('/roles/{role}/authorization-limits', [RoleAuthorizationLimitController::class, 'upsert'])
                ->whereNumber('role')
                ->middleware(RequireAuthPermission::class.':roles.update')
                ->name('api.v1.roles.authorization_limits.upsert');
            Route::get('/users', [UserController::class, 'index'])
                ->middleware(RequireAuthPermission::class.':users.view')
                ->name('api.v1.users.index');
            Route::post('/users', [UserController::class, 'store'])
                ->middleware(RequireAuthPermission::class.':users.create')
                ->name('api.v1.users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.update')
                ->name('api.v1.users.update');
            Route::patch('/users/{user}/password', [UserController::class, 'resetPassword'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.update')
                ->name('api.v1.users.password.reset');
            Route::get('/users/{user}/roles', [UserRoleAssignmentController::class, 'show'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.view')
                ->name('api.v1.users.roles.show');
            Route::put('/users/{user}/roles', [UserRoleAssignmentController::class, 'replace'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':roles.assign')
                ->name('api.v1.users.roles.replace');
            Route::get('/users/{user}/permissions', [UserPermissionAssignmentController::class, 'show'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':permissions.view')
                ->name('api.v1.users.permissions.show');
            Route::put('/users/{user}/permissions', [UserPermissionAssignmentController::class, 'replace'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':permissions.assign')
                ->name('api.v1.users.permissions.replace');
            Route::patch('/users/{user}/activate', [UserController::class, 'activate'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.activate')
                ->name('api.v1.users.activate');
            Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.deactivate')
                ->name('api.v1.users.deactivate');
            Route::get('/users/{user}/branches', [UserBranchAssignmentController::class, 'show'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.view')
                ->name('api.v1.users.branches.show');
            Route::put('/users/{user}/branches', [UserBranchAssignmentController::class, 'replace'])
                ->whereNumber('user')
                ->middleware(RequireAuthPermission::class.':users.branches.assign')
                ->name('api.v1.users.branches.replace');
        });
    });

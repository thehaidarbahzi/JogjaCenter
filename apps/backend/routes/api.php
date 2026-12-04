<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AssignRoleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuContentController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SupersetController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Authentication endpoints
Route::prefix("auth")->group(function () {
    Route::post("/login", [AuthController::class, "login"])->middleware("throttle:10,1")->name("login");
    Route::post("/request-reset", [AuthController::class, "generateReset"]);
    Route::post("/validate-reset", [AuthController::class, "validateReset"]);
    Route::post("/reset", [AuthController::class, "resetUser"]);
    Route::post("/register/validate", [UserController::class, "validateInvitation"]);
    Route::post("/register", [UserController::class, "acceptInvitation"]);
    Route::post("/register/invitation/{invitationId?}", [
        UserController::class,
        "acceptInvitation",
    ]);
});

// Public read access to menus, dashboard contents, and preferences (Visitor and User)
Route::match(["get", "post"], "/superset/guest-token", [SupersetController::class, "guestToken"]);
Route::prefix("app")->group(function () {
    Route::prefix("dashboard")->group(function () {
        Route::get("/menu/{id?}", [MenuController::class, "show"]);
        Route::get("/content/{id?}", [MenuContentController::class, "show"]);
        Route::match(["get", "post"], "/guest-token", [SupersetController::class, "guestToken"]);
    });
    Route::prefix("setting")->group(function () {
        Route::get("/preference/{id?}", [PreferenceController::class, "show"]);
    });
});

Route::middleware("auth:sanctum")->group(function () {
    Route::prefix("auth")->group(function () {
        Route::get("/me", [AuthController::class, "me"]);
        Route::post("/logout", [AuthController::class, "logout"]);
    });
});

// Superadmin-only role assignment & management
Route::middleware(["auth:sanctum", "role:superadmin"])->group(function () {
    Route::prefix("app")->group(function () {
        Route::prefix("user")->group(function () {
            // Assign / remove roles for users (AssignRoleController)
            Route::post("/role/assign", [AssignRoleController::class, "assign"]);
            Route::post("/role/remove", [AssignRoleController::class, "remove"]);
            Route::get("/{id}/roles", [AssignRoleController::class, "listUserRoles"]);
        });

        // Direct Role Assignment routes
        Route::prefix("role")->group(function () {
            Route::post("/assign", [AssignRoleController::class, "assign"]);
            Route::post("/remove", [AssignRoleController::class, "remove"]);
        });

        // Roles resource management
        Route::prefix("roles")->group(function () {
            Route::get("/", [RoleController::class, "index"]);
            Route::post("/", [RoleController::class, "store"]);
            Route::get("/{role}", [RoleController::class, "show"]);
        });
    });
});

// Dynamic management endpoints (subject to dynamic RBAC matrix in RequireRole)
Route::middleware(["auth:sanctum", "role:dynamic"])->group(function () {
    Route::prefix("app")->group(function () {
        // User management & invitations (governed by 'user' module permissions)
        Route::prefix("user")->group(function () {
            Route::get("/", [UserController::class, "index"]);
            Route::post("/invite", [UserController::class, "invite"]);
            Route::delete("/invitation/{id}", [UserController::class, "destroyInvitation"]);
            Route::get("/{id}", [UserController::class, "show"]);
            Route::put("/{id}", [UserController::class, "update"]);
            Route::delete("/{id}", [UserController::class, "destroy"]);
        });

        // System preferences (governed by 'preferensi' module permissions)
        Route::prefix("setting")->group(function () {
            Route::post("/preference", [PreferenceController::class, "add"]);
            Route::put("/preference", [PreferenceController::class, "update"]);
            Route::post("/preference/upload", [PreferenceController::class, "upload"]);
            Route::delete("/preference", [
                PreferenceController::class,
                "delete",
            ]);
        });

        // Superset routes (governed by 'superset' module permissions)
        Route::prefix("setting")->group(function () {
            Route::post("/superset/test-connection", [SupersetController::class, "testConnection"]);
            Route::get("/superset/{id}/dashboards", [SupersetController::class, "listDashboards"]);
            Route::post("/superset", [SupersetController::class, "add"]);
            Route::put("/superset", [SupersetController::class, "update"]);
            Route::delete("/superset", [
                SupersetController::class,
                "delete",
            ]);
            Route::get("/superset/{id?}", [
                SupersetController::class,
                "show",
            ]);
        });

        Route::prefix("dashboard")->group(function () {
            // Activity / Audit logs endpoint (governed by 'log' module permissions)
            Route::get("/logs/{id?}", [ActivityController::class, "show"]);

            // Superset alias under dashboard
            Route::post("/superset/test-connection", [SupersetController::class, "testConnection"]);
            Route::get("/superset/{id}/dashboards", [SupersetController::class, "listDashboards"]);
            Route::post("/superset", [SupersetController::class, "add"]);
            Route::put("/superset", [SupersetController::class, "update"]);
            Route::delete("/superset", [
                SupersetController::class,
                "delete",
            ]);
            Route::get("/superset/{id?}", [
                SupersetController::class,
                "show",
            ]);

            // Menu (Categories / Parent) endpoints: create, update, delete (governed by 'dashboard' module)
            Route::post("/menu", [MenuController::class, "add"]);
            Route::put("/menu", [MenuController::class, "update"]);
            Route::delete("/menu", [MenuController::class, "delete"]);

            // Menu Content (Dashboards) endpoints (governed by 'dashboard' module)
            Route::post("/content", [MenuContentController::class, "add"]);
            Route::put("/content", [
                MenuContentController::class,
                "update",
            ]);
            Route::delete("/content", [
                MenuContentController::class,
                "delete",
            ]);
        });
    });
});

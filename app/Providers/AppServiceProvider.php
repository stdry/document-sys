<?php

namespace App\Providers;

use App\Models\File;
use App\Models\FileShare;
use App\Models\Folder;
use App\Models\Metadata;
use App\Models\User;
use App\Models\UserGroup;
use App\Policies\FilePolicy;
use App\Policies\FileSharePolicy;
use App\Policies\FolderPolicy;
use App\Policies\MetadataPolicy;
use App\Policies\UserGroupPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Folder::class, FolderPolicy::class);
        Gate::policy(File::class, FilePolicy::class);
        Gate::policy(FileShare::class, FileSharePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(UserGroup::class, UserGroupPolicy::class);
        Gate::policy(Metadata::class, MetadataPolicy::class);

        Gate::before(function ($user, string $ability) {
            return $user->hasRole('admin') ? true : null;
        });
    }
}

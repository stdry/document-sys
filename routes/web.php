<?php

use App\Http\Controllers\HomeController;
use App\Livewire\Dashboard;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\MenuController;
use App\Livewire\Folder\Index as FolderIndex;
use App\Livewire\File\Index as FileIndex;
use App\Livewire\File\Edit as FileEdit;
use App\Livewire\File\View as FileView;
use App\Http\Controllers\ProfileController;
use App\Livewire\Account\AccessOverviewIndex;
use App\Livewire\Account\PasswordPolicyIndex;
use App\Livewire\Account\User;
use App\Livewire\Account\UserGroup;
use App\Livewire\AuditLog;
use App\Livewire\File\Approval;
use App\Livewire\Metadata\Index as MetadataIndex;
use App\Livewire\RecycleBin;
use App\Livewire\Folder\Approval as FolderApproval;
use App\Livewire\Search;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'home'])->name('home');


// Public link (rate-limited)
Route::group(['prefix' => '/public', 'as' => 'public.', 'middleware' => ['throttle:60,1']], function () {
    // File
    Route::get('share/{id}', [FileController::class, 'share_by_link'])->name('share.files');
    Route::get('file/download/{id}', [FileController::class, 'download'])->name('download.files');
    Route::get('file/preview/{id}', [FileController::class, 'preview'])->name('preview.files');

    Route::get('ext/{id}', [FileController::class, 'file_preview'])->name('ext.preview.files'); // existing preview file for api call
    Route::get('tmp/{file}', [FileController::class, 'tmp_preview'])->name('tmp.preview.files'); // temporary preview file for api call
    Route::get('airslate-pdf/{id}', [FileController::class, 'file_edit_airslate'])->name('ext.edit.files'); // existing edit file

    // Folder share (Fase 4)
    Route::get('share/folder/{id}', [\App\Http\Controllers\FolderShareController::class, 'show'])->name('share.folder');
    Route::get('share/folder/{id}/download', [\App\Http\Controllers\FolderShareController::class, 'download'])->name('share.folder.download');

    // Backward-compatible aliases
    Route::get('public/{id}', [FileController::class, 'share_by_link']);
    Route::get('file/dowload/{id}', [FileController::class, 'download']);

    // Folder
    Route::get('approval/folder/{id}', FolderApproval::class)->name('approval.folder');
});

// Profile
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'verified']], function () {

    Route::get('file/preview/{id}', [FileController::class, 'preview_admin'])->name('admin.preview.file')->middleware('permission:files.view');
    Route::get('file/version/{attachmentId}/download', [FileController::class, 'downloadVersion'])->name('admin.download.version')->middleware('permission:files.view');
    Route::get('file/approval/{id}', Approval::class)->name('approval.files');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/my-tasks', \App\Livewire\MyTasks::class)->name('my-tasks');
    Route::get('/reports', \App\Livewire\Admin\Reports::class)->name('reports')->middleware('permission:audit.view');

    Route::group(['prefix' => '/menu', 'as' => 'menu.', 'middleware' => ['permission:folders.manage']], function () {
        Route::post('/section-store', [MenuController::class, 'section_store'])->name('section.store');
        Route::get('/section-name-check', [MenuController::class, 'check_folder_name'])->name('section.check_name');
    });

    Route::get('/search', Search::class)->name('search')->middleware('permission:files.view');

    Route::group(['prefix' => '/folder', 'as' => 'folder.', 'middleware' => ['permission:files.view']], function () {
        Route::get('/', FolderIndex::class)->name('index');
    });

    Route::group(['prefix' => '/file', 'as' => 'file.', 'middleware' => ['permission:files.view']], function () {
        Route::get('/', FileIndex::class)->name('index');
        Route::get('edit/', FileEdit::class)->name('edit')->middleware('permission:files.manage');
        Route::get('view-online/', FileView::class)->name('view');
        Route::get('convert-jpg/{id}', [FileController::class, 'convertJPG'])->name('convert.jpg')->middleware('permission:files.manage');

        Route::group(['prefix' => '/mail', 'as' => 'mail.', 'middleware' => ['permission:shares.manage']], function () {
            Route::post('share/{id}', [EmailController::class, 'SendShareFileEmail'])->name('share');
            Route::post('approval/{id}', [EmailController::class, 'SendApprovalFileEmail'])->name('approval');
        });
    });

    Route::group(['prefix' => '/account', 'as' => 'account.'], function () {
        Route::get('/users', User::class)->name('users')->middleware('permission:users.manage');
        Route::get('/roles', \App\Livewire\Account\Roles::class)->name('roles')->middleware('permission:users.manage');
        Route::get('/user-groups', UserGroup::class)->name('user.group')->middleware('permission:groups.manage');
        Route::get('/access-overview', AccessOverviewIndex::class)->name('access.overview')->middleware('permission:shares.manage');
        Route::get('/password-policy', PasswordPolicyIndex::class)->name('password.policy')->middleware('permission:settings.manage');
    });

    Route::group(['prefix' => '/meta', 'as' => 'meta.', 'middleware' => ['permission:settings.manage']], function () {
        Route::get('/', MetadataIndex::class)->name('index');
    });

    Route::get('/audit', AuditLog::class)->name('audit-log')->middleware('permission:audit.view');

    Route::get('/recycle-bin', RecycleBin::class)->name('recycle-bin')->middleware('permission:files.manage');
});

require __DIR__ . '/auth.php';

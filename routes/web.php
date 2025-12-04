<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\App\Home\HomeController;
use App\Http\Controllers\App\HakAkses\HakAksesController;
use App\Http\Controllers\App\Todo\TodoController;
use App\Http\Controllers\App\RegisSemi\RegisSemiController;
use App\Http\Controllers\App\Penghargaan\PenghargaanBukuController;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Global Middleware Group
|--------------------------------------------------------------------------
| Semua rute di sini menggunakan throttle limit dan middleware Inertia
*/
Route::middleware(['throttle:req-limit', 'handle.inertia'])->group(function () {

    // ------------------------------------------------------------------
    // 1. SSO (Single Sign-On)
    // ------------------------------------------------------------------
    Route::prefix('sso')->group(function () {
        Route::get('/callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');
    });

    // ------------------------------------------------------------------
    // 2. AUTHENTICATION (Login, Logout, TOTP)
    // ------------------------------------------------------------------
    Route::prefix('auth')->group(function () {
        Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/login-check', [AuthController::class, 'postLoginCheck'])->name('auth.login-check');
        Route::post('/login-post', [AuthController::class, 'postLogin'])->name('auth.login-post');
        Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/totp', [AuthController::class, 'totp'])->name('auth.totp');
        Route::post('/totp-post', [AuthController::class, 'postTotp'])->name('auth.totp-post');
    });

    // ------------------------------------------------------------------
    // 3. PROTECTED ROUTES (Memerlukan otentikasi)
    // ------------------------------------------------------------------
    Route::middleware('check.auth')->group(function () {

        // Home / Main Dashboard
        Route::get('/', [HomeController::class, 'index'])->name('home');

        // DASHBOARDS BY ROLE
        Route::get('/dosen/home', function () {
            return inertia('app/dosen/dosen-home-page', ['pageName' => 'Dashboard Dosen']);
        })->name('dosen.home');

        Route::get('/hrd/home', function () {
            return inertia('app/home/kita-page', ['pageName' => 'Dashboard HRD']);
        })->name('hrd.home');


        // HAK AKSES (Management)
        Route::prefix('hak-akses')->group(function () {
            Route::get('/', [HakAksesController::class, 'index'])->name('hak-akses');
            Route::post('/change', [HakAksesController::class, 'postChange'])->name('hak-akses.change-post');
            Route::post('/delete', [HakAksesController::class, 'postDelete'])->name('hak-akses.delete-post');
            Route::post('/delete-selected', [HakAksesController::class, 'postDeleteSelected'])->name('hak-akses.delete-selected-post');
        });

        // TODO List
        Route::prefix('todo')->group(function () {
            Route::get('/', [TodoController::class, 'index'])->name('todo');
            Route::post('/change', [TodoController::class, 'postChange'])->name('todo.change-post');
            Route::post('/delete', [TodoController::class, 'postDelete'])->name('todo.delete-post');
        });

        /*
        |--------------------------------------------------------------------------
        | LPPM APPS
        |--------------------------------------------------------------------------
        */

        // 1. REGISTRASI SEMINAR / JURNAL (Untuk LppmKetua & Lppm Staff)
        Route::middleware('role:LppmKetua|Lppm Staff')
            ->prefix('regis-semi')
            ->name('regis-semi.')
            ->group(function () {
                
                // Index Pages
                Route::get('/', [RegisSemiController::class, 'index'])->name('index');
                Route::get('/buku-masuk', [RegisSemiController::class, 'indexBukuMasuk'])->name('indexx'); // <-- Rute ini sudah ada

                // Data Manipulation
                Route::post('/change', [RegisSemiController::class, 'postChange'])->name('change');
                Route::post('/delete', [RegisSemiController::class, 'postDelete'])->name('delete');
                Route::post('/delete-selected', [RegisSemiController::class, 'postDeleteSelected'])->name('delete-selected');

                // Detail, Approval, and Submission
                Route::get('/{id}/detail', [RegisSemiController::class, 'show'])->name('show');
                Route::get('/{id}/detail-staff', [RegisSemiController::class, 'showStaff'])->name('show.staff');

                // Approval Actions
                Route::post('/{id}/approve', [RegisSemiController::class, 'approve'])->name('approve');
                Route::post('/{id}/reject', [RegisSemiController::class, 'reject'])->name('reject');
                Route::post('/{id}/reject-staff', [RegisSemiController::class, 'rejectStaff'])->name('rejectStaff');

                // Results and Invitation
                Route::get('/{id}/result', [RegisSemiController::class, 'result'])->name('result');
                Route::get('/{id}/invite', [RegisSemiController::class, 'invite'])->name('invite');
                Route::post('/{id}/invite', [RegisSemiController::class, 'storeInvite'])->name('store-invite');
                Route::get('/{id}/link-google-drive', [RegisSemiController::class, 'showInvite'])->name('link-google-drive');
            });

        // ------------------- PENGHARGAAN DOSEN -------------------
        // Rute untuk Dosen (Pengajuan Penghargaan Buku)
        Route::prefix('penghargaan')
            ->middleware('role:Dosen')
            ->group(function () {

                Route::prefix('buku')->name('app.penghargaan.buku.')->group(function () {
                    // CRUD & Submission
                    Route::get('/', [PenghargaanBukuController::class, 'index'])->name('index');
                    Route::get('/ajukan', [PenghargaanBukuController::class, 'create'])->name('create');
                    Route::post('/', [PenghargaanBukuController::class, 'store'])->name('store');
                    Route::post('/submit/{id}', [PenghargaanBukuController::class, 'submit'])->name('submit'); // Submit data
                    Route::get('/{id}', [PenghargaanBukuController::class, 'show'])->name('detail');
                    
                    // Dokumen Upload
                    Route::get('/upload/{id}', [PenghargaanBukuController::class, 'uploadDocs'])->name('upload');
                    Route::post('/upload/{id}', [PenghargaanBukuController::class, 'storeUpload'])->name('store-upload');
                });
                
                // Dummy/Placeholder Routes
                Route::get('/dosen', function () { return 'Penghargaan Dosen UI (Dummy)'; })->name('penghargaan.dosen');
                Route::get('/penelitian', function () { return 'Penghargaan Penelitian UI (Dummy)'; })->name('penghargaan.penelitian');
            });

        // ------------------- PENGHARGAAN MAHASISWA -------------------
        // Rute untuk Mahasiswa
        Route::prefix('penghargaan')
            ->middleware('role:Mahasiswa')
            ->group(function () {
                Route::get('/mahasiswa', function () { return 'Penghargaan Mahasiswa UI (Dummy)'; })->name('penghargaan.mahasiswa');
            });

        // Notifikasi dummy
        Route::get('/notifikasi-dummy', function () { 
            return Inertia::render('app/notifikasi/page'); 
        })->name('notifications.index');
        
    }); // Penutup Route::middleware('check.auth')

}); // Penutup Route::middleware(['throttle...'])
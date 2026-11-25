<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\Kades\DashboardController as KadesDashboardController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\SakipController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StaffAuthController;
use App\Http\Controllers\StatistikController;
use App\Http\Controllers\Warga\AccountController as WargaAccountController;
use App\Http\Controllers\Warga\AuthController as WargaAuthController;
use App\Http\Controllers\Warga\PasswordResetController as WargaPasswordResetController;
use App\Http\Controllers\Warga\VerificationController as WargaVerificationController;
use App\Http\Controllers\Staff\AccountController;
use App\Http\Controllers\Staff\ProfileController;
use App\Http\Controllers\Staff\AiDesaController;
use App\Http\Controllers\Staff\ArsipController;
use App\Http\Controllers\Staff\AuditLogController;
use App\Http\Controllers\Staff\DataQualityController;
use App\Http\Controllers\Staff\DatabaseDesaController;
use App\Http\Controllers\Staff\FamilyController;
use App\Http\Controllers\Staff\GlobalSearchController;
use App\Http\Controllers\Staff\ResidentClassificationController;
use App\Http\Controllers\Staff\ResidentController;
use App\Http\Controllers\Staff\ResidentImportController;
use App\Http\Controllers\Staff\RolePermissionController;
use App\Http\Controllers\Staff\Sekretariat\IncomingLetterController;
use App\Http\Controllers\Staff\Sekretariat\OutgoingLetterController;
use App\Http\Controllers\Staff\UserDirectoryController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\DataScienceController;
use App\Http\Controllers\Staff\Kantor\AntreanController;
use App\Http\Controllers\Staff\Kantor\DisposisiController;
use App\Http\Controllers\Staff\Kantor\KalenderController;
use App\Http\Controllers\Staff\Kantor\PengaduanController as StaffPengaduanController;
use App\Http\Controllers\Staff\DesaMemoryController;
use App\Http\Controllers\Staff\DocumentComparisonController;
use App\Http\Controllers\Staff\KnowledgeController;
use App\Http\Controllers\Staff\MediaController;
use App\Http\Controllers\Staff\MonitoringController;
use App\Http\Controllers\Staff\NewsAiController;
use App\Http\Controllers\Staff\NewsController as StaffNewsController;
use App\Http\Controllers\Staff\NotificationController;
use App\Http\Controllers\Staff\PelayananController;
use App\Models\LetterType;
use App\Models\VillageHistory;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - DESA-KNOWLEDGE "OTAK DESA" (Desa Penambangan)
|--------------------------------------------------------------------------
| Portal publik (warga) di atas, area staff/Kades di bawah.
| Semua route staff dijaga 'staff.auth' + 'permission:<izin>' (RBAC, lihat
| PermissionSeeder). Aksi publik yang menulis data diberi rate limit.
*/

// ================= PORTAL PUBLIK (WARGA) =================

Route::get('/', [PublicPortalController::class, 'index'])->name('public.home');

Route::prefix('profil')->name('public.profil.')->group(function () {
    Route::get('/sejarah', fn () => view('warga.profil.sejarah', [
        'histories' => VillageHistory::orderByDesc('year')->orderBy('order_number')->get(),
    ]))->name('sejarah');

    Route::get('/visi-misi', fn () => view('warga.profil.visi-misi', [
        'profile' => VillageProfile::current(),
    ]))->name('visi-misi');

    Route::get('/struktur', fn () => view('warga.profil.struktur', [
        'profile' => VillageProfile::current(),
        'officials' => VillageOfficial::active()->get(),
    ]))->name('struktur');
});

// Halaman informasi (Profil, PPID, Zona Integritas, Layanan, Inovasi) dari database
Route::get('/halaman/{section}', [PageController::class, 'index'])->name('public.page.section');
Route::get('/halaman/{section}/{slug}', [PageController::class, 'show'])->name('public.page');

Route::prefix('berita')->name('public.berita.')->group(function () {
    Route::get('/', [NewsController::class, 'index'])->name('index');
    Route::get('/{slug}', [NewsController::class, 'show'])->name('show');
});

Route::prefix('dokumen')->name('public.knowledge.')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('index');
    Route::get('/{document:slug}', [DocumentController::class, 'show'])->name('show');
    Route::get('/{document:slug}/berkas', [DocumentController::class, 'file'])->name('file');
});

Route::prefix('layanan')->name('public.layanan.')->group(function () {
    Route::get('/', fn () => view('warga.layanan.index', [
        'letterTypes' => LetterType::where('is_active', true)->orderBy('name')->get(),
    ]))->name('index');

    // 'warga.required' hanya berlaku bila WARGA_REQUIRE_LOGIN_FOR_LETTERS=true (default false: tanpa login tetap bisa).
    Route::get('/ajukan', fn () => view('warga.layanan.ajukan', [
        'letterTypes' => LetterType::where('is_active', true)->orderBy('name')->get(),
        'selectedType' => request('jenis') ? LetterType::where('code', request('jenis'))->first() : null,
    ]))->name('ajukan')->middleware('warga.required');

    Route::post('/ajukan', [PublicPortalController::class, 'submitSurat'])->name('submit')->middleware(['warga.required', 'throttle:6,1']);
    Route::get('/status', [PublicPortalController::class, 'letterStatus'])->name('status');
});

Route::prefix('pengaduan')->name('public.pengaduan.')->group(function () {
    Route::get('/', [ComplaintController::class, 'create'])->name('create');
    Route::post('/', [ComplaintController::class, 'store'])->name('submit')->middleware('throttle:6,1');
    Route::get('/status', [ComplaintController::class, 'status'])->name('status');
});

Route::get('/statistik/{kind?}', [StatistikController::class, 'show'])->where('kind', '[a-z\-]+')->name('public.statistik');
Route::redirect('/data-penduduk', '/statistik/penduduk')->name('public.penduduk');
Route::get('/agenda', [AgendaController::class, 'index'])->name('public.agenda');
Route::get('/galeri', [GalleryController::class, 'index'])->name('public.galeri');
Route::get('/sakip/{year}', [SakipController::class, 'show'])->whereNumber('year')->name('public.sakip');
Route::get('/cari', [SearchController::class, 'index'])->name('public.search');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/ai-desa', fn () => view('warga.ai-desa.chat'))->name('public.ai-desa.chat');
Route::post('/api/ai-chat', [PublicPortalController::class, 'aiAssist'])->name('public.ai.chat')->middleware('throttle:20,1');
Route::get('/api/ai-suggestions', [PublicPortalController::class, 'aiSuggestions'])->name('public.ai.suggestions')->middleware('throttle:30,1');
Route::get('/api/ai-chat/history', [PublicPortalController::class, 'aiHistory'])->name('public.ai.history');
Route::post('/api/ai-chat/reset', [PublicPortalController::class, 'aiReset'])->name('public.ai.reset');


// ================= AKUN WARGA (sign up, login, Akun Saya) =================
// Role "warga" = pengguna biasa: boleh portal publik + "Akun Saya", TIDAK punya akses area staff.
// Jalur login warga dan staff dipisah; akun staff tidak bisa masuk lewat sini dan sebaliknya.

Route::get('/masuk', [WargaAuthController::class, 'showLogin'])->name('warga.login');
Route::post('/masuk', [WargaAuthController::class, 'login'])->name('warga.login.submit')->middleware('throttle:10,1');
Route::get('/daftar', [WargaAuthController::class, 'showRegister'])->name('warga.register');
Route::post('/daftar', [WargaAuthController::class, 'register'])->name('warga.register.submit')->middleware('throttle:6,10');
Route::post('/keluar', [WargaAuthController::class, 'logout'])->name('warga.logout');

Route::get('/lupa-password', [WargaPasswordResetController::class, 'showForgot'])->name('warga.password.request');
Route::post('/lupa-password', [WargaPasswordResetController::class, 'sendLink'])->name('warga.password.email')->middleware('throttle:5,10');
Route::get('/reset-password/{token}', [WargaPasswordResetController::class, 'showReset'])->name('warga.password.reset');
Route::post('/reset-password', [WargaPasswordResetController::class, 'reset'])->name('warga.password.store')->middleware('throttle:10,10');

// Tautan dari email: bertanda tangan (signed), tidak butuh sesi login.
Route::get('/verifikasi-email/{id}/{hash}', [WargaVerificationController::class, 'verify'])
    ->whereNumber('id')->middleware(['signed', 'throttle:10,1'])->name('warga.verify');

Route::prefix('akun')->name('warga.')->middleware('warga.auth')->group(function () {
    Route::get('/', [WargaAccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengaduan/{complaint}', [WargaAccountController::class, 'complaint'])->whereNumber('complaint')->name('pengaduan.show');
    Route::get('/surat/{letterRequest}', [WargaAccountController::class, 'letter'])->whereNumber('letterRequest')->name('surat.show');
    Route::get('/profil', [WargaAccountController::class, 'profile'])->name('profil');
    Route::put('/profil', [WargaAccountController::class, 'updateProfile'])->name('profil.update');
    Route::put('/email', [WargaAccountController::class, 'updateEmail'])->middleware('throttle:5,10')->name('email.update');
    Route::put('/password', [WargaAccountController::class, 'updatePassword'])->middleware('throttle:5,10')->name('password.update');
    Route::post('/verifikasi-ulang', [WargaVerificationController::class, 'resend'])->middleware('throttle:3,10')->name('verification.send');
});

// ================= AUTENTIKASI STAFF & KADES =================

Route::post('/staff-login', [StaffAuthController::class, 'login'])->name('staff.login')->middleware('throttle:8,1');
Route::post('/staff-logout', [StaffAuthController::class, 'logout'])->name('staff.logout');

// ================= AREA STAFF (staff + kades) =================

Route::prefix('staff')->name('staff.')->middleware('staff.auth')->group(function () {

    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    // --- CMS Berita (workflow: draft -> review -> terbit -> arsip) ---
    Route::prefix('berita')->name('berita.')->group(function () {
        $anyNews = 'permission:news.create,news.edit,news.publish,news.review';

        Route::get('/', [StaffNewsController::class, 'index'])->middleware($anyNews)->name('index');
        Route::get('/create', [StaffNewsController::class, 'create'])->middleware('permission:news.create')->name('create');
        Route::post('/', [StaffNewsController::class, 'store'])->middleware('permission:news.create')->name('store');
        Route::post('/ai-draft', [NewsAiController::class, 'draft'])->middleware(['permission:news.create,news.edit', 'throttle:20,1'])->name('ai-draft');
        Route::get('/{news}/edit', [StaffNewsController::class, 'edit'])->middleware($anyNews)->name('edit');
        Route::get('/{news}/preview', [StaffNewsController::class, 'preview'])->middleware($anyNews)->name('preview');
        Route::put('/{news}', [StaffNewsController::class, 'update'])->middleware('permission:news.edit,news.publish')->name('update');
        Route::patch('/{news}/status', [StaffNewsController::class, 'status'])->middleware($anyNews)->name('status');
        Route::delete('/{news}', [StaffNewsController::class, 'destroy'])->middleware('permission:news.delete')->name('destroy');
    });

    // --- Media Library ---
    Route::prefix('media')->name('media.')->middleware('permission:news.create,news.edit,news.publish')->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::post('/', [MediaController::class, 'store'])->name('store');
        Route::patch('/{media}', [MediaController::class, 'update'])->name('update');
        Route::delete('/{media}', [MediaController::class, 'destroy'])->name('destroy');
    });

    // --- Knowledge Desa ---
    Route::prefix('knowledge')->name('knowledge.')->group(function () {
        Route::get('/', [KnowledgeController::class, 'index'])->middleware('permission:document.view')->name('index');
        // Rute statis harus berada SEBELUM '/{document}' agar tidak dianggap id dokumen.
        Route::get('/bandingkan', [DocumentComparisonController::class, 'index'])->middleware('permission:document.view')->name('compare');
        Route::get('/desa-memory', [DesaMemoryController::class, 'index'])->middleware('permission:document.view')->name('memory');
        Route::get('/create', [KnowledgeController::class, 'create'])->middleware('permission:document.upload')->name('create');
        Route::post('/', [KnowledgeController::class, 'store'])->middleware('permission:document.upload')->name('store');
        Route::get('/{document}', [KnowledgeController::class, 'show'])->middleware('permission:document.view')->name('show');
        Route::get('/{document}/berkas', [KnowledgeController::class, 'file'])->middleware('permission:document.view')->name('file');
        Route::get('/{document}/edit', [KnowledgeController::class, 'edit'])->middleware('permission:document.upload')->name('edit');
        Route::put('/{document}', [KnowledgeController::class, 'update'])->middleware('permission:document.upload')->name('update');
        Route::post('/{document}/summarize', [KnowledgeController::class, 'summarize'])->middleware('permission:document.upload')->name('summarize');
        Route::delete('/{document}', [KnowledgeController::class, 'destroy'])->middleware('permission:document.delete')->name('destroy');
    });

    // --- Pelayanan Masyarakat ---
    Route::prefix('pelayanan')->name('pelayanan.')->middleware('permission:service.manage')->group(function () {
        Route::get('/', [PelayananController::class, 'index'])->name('index');
        Route::get('/lampiran/{attachment}', [PelayananController::class, 'attachment'])->name('attachment');
        Route::get('/{letterRequest}', [PelayananController::class, 'show'])->name('show');
        Route::patch('/{letterRequest}/status', [PelayananController::class, 'updateStatus'])->name('update-status');
    });

    // --- Pengguna & Akses (hanya-baca): izin users.manage / roles.manage ---
    Route::get('/pengguna', [UserDirectoryController::class, 'index'])->middleware('permission:users.manage')->name('pengguna.index');
    Route::get('/peran-izin', [RolePermissionController::class, 'index'])->middleware('permission:roles.manage')->name('peran.index');

    // --- Pencarian global topbar (hasil dibatasi izin) ---
    Route::get('/cari', GlobalSearchController::class)->middleware(['permission:dashboard.view', 'throttle:60,1'])->name('search');

    // --- Database Desa (penduduk & keluarga DEMO) ---
    // Izin per aksi (lihat PermissionSeeder). Rute statis (create/export/import) SEBELUM {resident}/{family}.
    Route::prefix('database-desa')->name('database.')->group(function () {
        Route::get('/', [DatabaseDesaController::class, 'index'])->middleware('permission:resident.view')->name('index');
        Route::get('/riwayat', [DatabaseDesaController::class, 'history'])->middleware('permission:resident.view')->name('riwayat');
        Route::get('/kualitas-data', [DataQualityController::class, 'index'])->middleware('permission:resident.view')->name('kualitas');
        Route::get('/kualitas-data/export', [DataQualityController::class, 'export'])->middleware(['permission:resident.export', 'throttle:10,1'])->name('kualitas.export');
        Route::get('/klasifikasi', [ResidentClassificationController::class, 'index'])->middleware('permission:resident.view')->name('klasifikasi');

        Route::prefix('penduduk')->name('penduduk.')->group(function () {
            Route::get('/', [ResidentController::class, 'index'])->middleware('permission:resident.view')->name('index');
            Route::get('/create', [ResidentController::class, 'create'])->middleware('permission:resident.create')->name('create');
            Route::post('/', [ResidentController::class, 'store'])->middleware('permission:resident.create')->name('store');
            Route::get('/export', [ResidentController::class, 'export'])->middleware(['permission:resident.export', 'throttle:20,1'])->name('export');
            Route::get('/{resident}', [ResidentController::class, 'show'])->middleware('permission:resident.view')->name('show');
            Route::get('/{resident}/edit', [ResidentController::class, 'edit'])->middleware('permission:resident.edit')->name('edit');
            Route::put('/{resident}', [ResidentController::class, 'update'])->middleware('permission:resident.edit')->name('update');
            Route::patch('/{resident}/verifikasi', [ResidentController::class, 'verify'])->middleware('permission:resident.edit')->name('verify');
            Route::patch('/{resident}/arsip', [ResidentController::class, 'archive'])->middleware('permission:resident.delete')->name('archive');
            Route::patch('/{resident}/pulihkan', [ResidentController::class, 'restore'])->middleware('permission:resident.delete')->name('restore');
        });

        Route::prefix('keluarga')->name('keluarga.')->group(function () {
            Route::get('/', [FamilyController::class, 'index'])->middleware('permission:resident.view')->name('index');
            Route::get('/create', [FamilyController::class, 'create'])->middleware('permission:resident.create')->name('create');
            Route::post('/', [FamilyController::class, 'store'])->middleware('permission:resident.create')->name('store');
            Route::get('/{family}', [FamilyController::class, 'show'])->middleware('permission:resident.view')->name('show');
            Route::get('/{family}/edit', [FamilyController::class, 'edit'])->middleware('permission:resident.edit')->name('edit');
            Route::put('/{family}', [FamilyController::class, 'update'])->middleware('permission:resident.edit')->name('update');
        });

        Route::prefix('import')->name('import.')->middleware('permission:resident.import')->group(function () {
            Route::get('/', [ResidentImportController::class, 'form'])->name('form');
            Route::get('/contoh', [ResidentImportController::class, 'template'])->name('template');
            Route::post('/', [ResidentImportController::class, 'upload'])->middleware('throttle:10,1')->name('upload');
            Route::get('/pratinjau', [ResidentImportController::class, 'preview'])->name('preview');
            Route::post('/simpan', [ResidentImportController::class, 'commit'])->middleware('throttle:10,1')->name('commit');
            Route::delete('/batal', [ResidentImportController::class, 'cancel'])->name('cancel');
        });
    });

    // --- Arsip Masyarakat ---
    Route::prefix('arsip')->name('arsip.')->middleware('permission:resident.view')->group(function () {
        Route::get('/', [ArsipController::class, 'index'])->name('index');
        Route::get('/download/{archive}', [ArsipController::class, 'download'])->name('download');
        Route::get('/{nik}', [ArsipController::class, 'show'])->name('show');
    });

    // --- Manajemen Kantor Desa ---
    Route::prefix('kantor')->name('kantor.')->group(function () {
        Route::prefix('antrean')->name('antrean.')->middleware('permission:service.manage')->group(function () {
            Route::get('/', [AntreanController::class, 'index'])->name('index');
            Route::post('/call-next', [AntreanController::class, 'callNext'])->name('call-next');
            Route::patch('/{queue}/status', [AntreanController::class, 'updateStatus'])->name('update-status');
        });

        Route::prefix('pengaduan')->name('pengaduan.')->middleware('permission:complaint.manage')->group(function () {
            Route::get('/', [StaffPengaduanController::class, 'index'])->name('index');
            Route::get('/{complaint}/lampiran', [StaffPengaduanController::class, 'attachment'])->name('attachment');
            Route::get('/{complaint}', [StaffPengaduanController::class, 'show'])->name('show');
            Route::post('/{complaint}/respond', [StaffPengaduanController::class, 'respond'])->name('respond');
        });

        Route::prefix('disposisi')->name('disposisi.')->middleware('permission:dashboard.view')->group(function () {
            Route::get('/', [DisposisiController::class, 'index'])->name('index');
            Route::get('/create', [DisposisiController::class, 'create'])->name('create');
            Route::post('/', [DisposisiController::class, 'store'])->name('store');
            Route::patch('/{disposition}/status', [DisposisiController::class, 'updateStatus'])->name('update-status');
        });

        Route::prefix('kalender')->name('kalender.')->middleware('permission:dashboard.view')->group(function () {
            Route::get('/', [KalenderController::class, 'index'])->name('index');
            Route::get('/create', [KalenderController::class, 'create'])->name('create');
            Route::post('/', [KalenderController::class, 'store'])->name('store');
            // Ubah / jadwal ulang / hapus kegiatan: semua staf & Kades (izin dashboard.view, sama seperti menambah).
            Route::get('/{event}/edit', [KalenderController::class, 'edit'])->name('edit');
            Route::put('/{event}', [KalenderController::class, 'update'])->name('update');
            Route::delete('/{event}', [KalenderController::class, 'destroy'])->name('destroy');
        });
    });

    // --- Sekretariat: surat masuk & surat keluar ---
    // Lihat = mail.view; catat/ubah/ubah status = mail.manage; setujui/tolak surat keluar = mail.approve.
    Route::prefix('sekretariat')->name('sekretariat.')->group(function () {
        Route::prefix('surat-masuk')->name('masuk.')->middleware('permission:mail.view')->group(function () {
            Route::get('/', [IncomingLetterController::class, 'index'])->name('index');
            Route::get('/create', [IncomingLetterController::class, 'create'])->middleware('permission:mail.manage')->name('create');
            Route::post('/', [IncomingLetterController::class, 'store'])->middleware('permission:mail.manage')->name('store');
            Route::get('/{letter}', [IncomingLetterController::class, 'show'])->name('show');
            Route::get('/{letter}/lampiran', [IncomingLetterController::class, 'attachment'])->middleware('throttle:60,1')->name('attachment');
            Route::get('/{letter}/edit', [IncomingLetterController::class, 'edit'])->middleware('permission:mail.manage')->name('edit');
            Route::put('/{letter}', [IncomingLetterController::class, 'update'])->middleware('permission:mail.manage')->name('update');
            Route::patch('/{letter}/status', [IncomingLetterController::class, 'transition'])->middleware('permission:mail.manage')->name('transition');
        });

        Route::prefix('surat-keluar')->name('keluar.')->middleware('permission:mail.view')->group(function () {
            Route::get('/', [OutgoingLetterController::class, 'index'])->name('index');
            Route::get('/create', [OutgoingLetterController::class, 'create'])->middleware('permission:mail.manage')->name('create');
            Route::post('/', [OutgoingLetterController::class, 'store'])->middleware('permission:mail.manage')->name('store');
            Route::get('/{letter}', [OutgoingLetterController::class, 'show'])->name('show');
            Route::get('/{letter}/lampiran', [OutgoingLetterController::class, 'attachment'])->middleware('throttle:60,1')->name('attachment');
            Route::get('/{letter}/edit', [OutgoingLetterController::class, 'edit'])->middleware('permission:mail.manage')->name('edit');
            Route::put('/{letter}', [OutgoingLetterController::class, 'update'])->middleware('permission:mail.manage')->name('update');
            Route::patch('/{letter}/ajukan', [OutgoingLetterController::class, 'submit'])->middleware('permission:mail.manage')->name('submit');
            Route::patch('/{letter}/setujui', [OutgoingLetterController::class, 'approve'])->middleware('permission:mail.approve')->name('approve');
            Route::patch('/{letter}/tolak', [OutgoingLetterController::class, 'reject'])->middleware('permission:mail.approve')->name('reject');
            Route::patch('/{letter}/kirim', [OutgoingLetterController::class, 'send'])->middleware('permission:mail.manage')->name('send');
        });
    });

    // --- Monitoring & Data Science ---
    Route::prefix('monitoring')->name('monitoring.')->middleware('permission:monitoring.manage,reports.view')->group(function () {
        Route::get('/', [MonitoringController::class, 'index'])->name('index');
        Route::get('/anggaran', [MonitoringController::class, 'anggaran'])->name('anggaran');
        Route::get('/pembangunan', [MonitoringController::class, 'pembangunan'])->name('pembangunan');
    });

    Route::prefix('data-science')->name('data-science.')->middleware('permission:reports.view')->group(function () {
        Route::get('/', [DataScienceController::class, 'index'])->name('index');
        Route::post('/analyze', [DataScienceController::class, 'analyze'])->middleware('throttle:20,1')->name('analyze');
    });

    // --- AI Desa (staff/kades; cakupan dokumen mengikuti role) ---
    Route::get('/ai-desa', [AiDesaController::class, 'index'])->middleware('permission:ai.use')->name('ai-desa.index');

    // --- Audit Log & Notifikasi ---
    Route::get('/audit-log', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');

    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/baca-semua', [NotificationController::class, 'readAll'])->name('read-all');
        Route::post('/{id}', [NotificationController::class, 'read'])->name('read');
    });

    // --- Akun ---
    Route::prefix('akun')->name('akun.')->group(function () {
        Route::get('/profil', [AccountController::class, 'profile'])->name('profil');
        Route::put('/profil', [AccountController::class, 'updateProfile'])->name('update-profil');
        Route::get('/ubah-password', [AccountController::class, 'edit'])->name('password');
        Route::put('/password', [AccountController::class, 'updatePassword'])->name('update-password');
        Route::put('/pin', [AccountController::class, 'updatePin'])->name('update-pin');

        // --- Profil publik perangkat desa (route lama dipertahankan) ---
        // URI sengaja berbeda dari /akun/profil ("Profil Saya"). Dua route dengan
        // method + URI yang sama saling menimpa di RouteCollection sehingga nama
        // 'staff.akun.profil' hilang dan seluruh halaman staff gagal dirender.
        Route::get('/profil-publik', [ProfileController::class, 'edit'])->name('profil.edit');
        Route::put('/profil-publik', [ProfileController::class, 'update'])->name('profil.update');
    });
});

// ================= AREA KADES (khusus Kepala Desa) =================

Route::prefix('kades')->name('kades.')->middleware(['staff.auth', 'role:kades'])->group(function () {
    Route::get('/dashboard', [KadesDashboardController::class, 'index'])->name('dashboard');
});

// Fallback route untuk melayani file publik storage di Windows/OneDrive bila symlink tidak didukung OS
Route::get('/storage/{path}', function (string $path) {
    $filePath = public_path('storage/'.$path);
    if (! file_exists($filePath)) {
        $filePath = storage_path('app/public/'.$path);
    }
    abort_unless(file_exists($filePath), 404);

    return response()->file($filePath);
})->where('path', '.*')->name('storage.local');

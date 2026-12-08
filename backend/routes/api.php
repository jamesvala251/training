<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MentorController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::get('/home', [PublicController::class, 'home']);
Route::get('/programs', [PublicController::class, 'programs']);
Route::get('/programs/{slug}', [PublicController::class, 'program']);
Route::get('/settings', [PublicController::class, 'settings']);
Route::get('/certificates/{code}', [PublicController::class, 'verifyCertificate']);
Route::get('/sitemap.xml', [PublicController::class, 'sitemap']);
Route::post('/contact', [PublicController::class, 'contact'])->middleware('throttle:contact');
Route::post('/payments/webhook', [PaymentController::class, 'webhook']);

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:login');
Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:login');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/password/change', [AuthController::class, 'changePassword']);

    Route::middleware('password.fresh')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/email/resend', [AuthController::class, 'resendEmail']);
    Route::post('/mobile/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/mobile/verify', [AuthController::class, 'verifyOtp']);

    Route::middleware('role:student')->prefix('student')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard']);
        Route::get('/enrollments', [StudentController::class, 'enrollments']);
        Route::post('/enrollments', [StudentController::class, 'enroll']);
        Route::get('/enrollments/{enrollment}', [StudentController::class, 'showEnrollment']);
        Route::get('/materials', [StudentController::class, 'materials']);
        Route::post('/modules/{module}/complete', [StudentController::class, 'completeModule']);
        Route::get('/assignments', [StudentController::class, 'assignments']);
        Route::post('/assignments/{assignment}/submit', [StudentController::class, 'submitAssignment']);
        Route::get('/projects', [StudentController::class, 'projects']);
        Route::post('/projects', [StudentController::class, 'submitProject']);
        Route::get('/feedback', [StudentController::class, 'feedback']);
        Route::get('/certificates', [StudentController::class, 'certificates']);
        Route::get('/certificates/{certificate}/file', [StudentController::class, 'certificateFile']);
        Route::get('/payments', [StudentController::class, 'payments']);
        Route::get('/payments/{payment}/receipt', [StudentController::class, 'receipt']);
        Route::post('/payments/order', [PaymentController::class, 'order']);
        Route::post('/payments/verify', [PaymentController::class, 'verify']);
        Route::get('/notifications', [StudentController::class, 'notifications']);
        Route::post('/support', [StudentController::class, 'support']);
        if (app()->environment(['local', 'testing'])) {
            Route::post('/payments/demo', [PaymentController::class, 'demo']);
        }
    });

    Route::middleware('role:mentor')->prefix('mentor')->group(function () {
        Route::get('/dashboard', [MentorController::class, 'dashboard']);
        Route::get('/batches', [MentorController::class, 'batches']);
        Route::get('/batches/{batch}', [MentorController::class, 'showBatch']);
        Route::get('/submissions', [MentorController::class, 'submissions']);
        Route::post('/submissions/{submission}/review', [MentorController::class, 'reviewSubmission']);
        Route::get('/projects', [MentorController::class, 'projects']);
        Route::post('/projects/{project}/review', [MentorController::class, 'reviewProject']);
        Route::post('/enrollments/{enrollment}/recommend', [MentorController::class, 'recommend']);
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/students', [AdminController::class, 'students']);
        Route::get('/students/export', [AdminController::class, 'exportStudents']);
        Route::delete('/students/{user}', [AdminController::class, 'deleteStudent']);
        Route::get('/programs', [AdminController::class, 'programs']);
        Route::post('/programs', [AdminController::class, 'storeProgram']);
        Route::put('/programs/{program}', [AdminController::class, 'updateProgram']);
        Route::get('/batches', [AdminController::class, 'batches']);
        Route::post('/batches', [AdminController::class, 'storeBatch']);
        Route::get('/mentors', [AdminController::class, 'mentors']);
        Route::post('/mentors', [AdminController::class, 'storeMentor']);
        Route::get('/materials', [AdminController::class, 'materials']);
        Route::post('/materials', [AdminController::class, 'storeMaterial']);
        Route::delete('/materials/{material}', [AdminController::class, 'deleteMaterial']);
        Route::get('/assignments', [AdminController::class, 'assignments']);
        Route::post('/assignments', [AdminController::class, 'storeAssignment']);
        Route::get('/project-submissions', [AdminController::class, 'projects']);
        Route::get('/payments', [AdminController::class, 'payments']);
        Route::get('/coupons', [AdminController::class, 'coupons']);
        Route::post('/coupons', [AdminController::class, 'storeCoupon']);
        Route::get('/certificates', [AdminController::class, 'certificateIndex']);
        Route::get('/certificates/eligible', [AdminController::class, 'eligible']);
        Route::get('/certificates/{certificate}/file', [AdminController::class, 'certificateFile']);
        Route::post('/certificates/issue', [AdminController::class, 'issueCertificate']);
        Route::post('/certificates/{certificate}/revoke', [AdminController::class, 'revokeCertificate']);
        Route::get('/testimonials', [AdminController::class, 'testimonials']);
        Route::post('/testimonials', [AdminController::class, 'storeTestimonial']);
        Route::get('/enquiries', [AdminController::class, 'enquiries']);
        Route::patch('/enquiries/{enquiry}', [AdminController::class, 'updateEnquiry']);
        Route::post('/notifications', [AdminController::class, 'notify']);
        Route::get('/reports', [AdminController::class, 'reports']);
        Route::get('/settings', [AdminController::class, 'settings']);
        Route::put('/settings', [AdminController::class, 'updateSettings']);
    });
    });
});

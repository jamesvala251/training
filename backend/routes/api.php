<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminLearningController;
use App\Http\Controllers\Api\AdminLmsController;
use App\Http\Controllers\Api\LearningController;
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
Route::get('/certificates/verify/{token}', [PublicController::class, 'verifyCertificateToken']);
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
        Route::get('/learning', [LearningController::class, 'home']);
        Route::get('/learning/{enrollment}', [LearningController::class, 'curriculum']);
        Route::get('/lessons/{lesson}', [LearningController::class, 'showLesson']);
        Route::post('/lessons/{lesson}/progress', [LearningController::class, 'saveProgress']);
        Route::post('/lessons/{lesson}/complete', [LearningController::class, 'completeLesson']);
        Route::get('/lessons/{lesson}/pdf', [LearningController::class, 'lessonPdf']);
        Route::get('/modules/{module}/notes', [LearningController::class, 'modulePdf']);
        Route::get('/assessments', [LearningController::class, 'assessments']);
        Route::get('/assessments/{assessment}', [LearningController::class, 'showAssessment']);
        Route::post('/assessments/{assessment}/attempts', [LearningController::class, 'attemptAssessment']);
        Route::get('/assignments/{assignment}/file', [StudentController::class, 'assignmentFile']);
        Route::get('/materials', [StudentController::class, 'materials']);
        Route::post('/modules/{module}/complete', [StudentController::class, 'completeModule']);
        Route::get('/assignments', [StudentController::class, 'assignments']);
        Route::post('/assignments/{assignment}/submit', [StudentController::class, 'submitAssignment']);
        Route::get('/projects', [StudentController::class, 'projects']);
        Route::post('/projects', [StudentController::class, 'submitProject']);
        Route::get('/feedback', [StudentController::class, 'feedback']);
        Route::get('/offer-letters', [StudentController::class, 'offerLetters']);
        Route::get('/offer-letters/{offerLetter}/file', [StudentController::class, 'offerLetterFile']);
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
        Route::get('/lms/{program}', [AdminLmsController::class, 'tree']);
        Route::put('/lms/{program}/rules', [AdminLmsController::class, 'updateRules']);
        Route::get('/lms/{program}/progress', [AdminLmsController::class, 'progress']);
        Route::post('/lms/modules/{module}/lessons', [AdminLmsController::class, 'saveLesson']);
        Route::get('/lms/lessons/{lesson}', [AdminLmsController::class, 'showLesson']);
        Route::put('/lms/lessons/{lesson}', [AdminLmsController::class, 'updateLesson']);
        Route::get('/lms/lessons/{lesson}/pdf', [AdminLmsController::class, 'lessonPdf']);
        Route::post('/lms/{program}/assessments', [AdminLmsController::class, 'saveAssessment']);
        Route::get('/lms/assessments/{assessment}/questions', [AdminLmsController::class, 'questions']);
        Route::post('/lms/assessments/{assessment}/questions', [AdminLmsController::class, 'saveQuestion']);
        Route::put('/lms/questions/{question}', [AdminLmsController::class, 'updateQuestion']);
        Route::delete('/lms/questions/{question}', [AdminLmsController::class, 'deleteQuestion']);
        Route::get('/submissions/{submission}/file', [AdminLearningController::class, 'submissionFile']);
        Route::get('/curriculum/{program}', [AdminLearningController::class, 'curriculum']);
        Route::post('/curriculum/{program}/months', [AdminLearningController::class, 'storeMonth']);
        Route::post('/curriculum/{program}/modules', [AdminLearningController::class, 'storeModule']);
        Route::get('/submissions', [AdminLearningController::class, 'submissions']);
        Route::post('/submissions/{submission}/review', [AdminLearningController::class, 'reviewSubmission']);
        Route::post('/projects/{project}/review', [AdminLearningController::class, 'reviewProject']);
        Route::post('/enrollments/{enrollment}/early-completion', [AdminLearningController::class, 'authorizeEarlyCompletion']);
        Route::post('/enrollments/{enrollment}/approve-completion', [AdminLearningController::class, 'approveCompletion']);
        Route::get('/offer-letters', [AdminLearningController::class, 'offerLetters']);
        Route::get('/offer-letters/{offerLetter}/file', [AdminLearningController::class, 'offerLetterFile']);
        Route::post('/offer-letters/{offerLetter}/reissue', [AdminLearningController::class, 'reissueOfferLetter']);
        Route::get('/certificates/eligible', [AdminController::class, 'eligible']);
        Route::get('/certificates/{certificate}/file', [AdminController::class, 'certificateFile']);
        Route::post('/certificates/issue', [AdminController::class, 'issueCertificate']);
        Route::post('/certificates/{certificate}/revoke', [AdminController::class, 'revokeCertificate']);
        Route::post('/certificates/{certificate}/reissue', [AdminLearningController::class, 'reissueCertificate']);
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

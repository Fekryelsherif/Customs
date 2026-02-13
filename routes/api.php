<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminReleaseRequestReviewController;
use App\Http\Controllers\Api\Admin\AdminShipmentReviewController;
use App\Http\Controllers\Api\Admin\AdminSupportTicketController;
use App\Http\Controllers\Api\Admin\AdminTaskController;
use App\Http\Controllers\Api\Admin\RealeaseRequestController;
use App\Http\Controllers\Api\Admin\TaskController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\Importer\DashboardController;
use App\Http\Controllers\Api\Importer\ImporterAuthController;
use App\Http\Controllers\Api\Importer\ImporterController;
use App\Http\Controllers\Api\Importer\ImporterPickupController;
use App\Http\Controllers\Api\Importer\ShipmentController;
use App\Http\Controllers\Api\Importer\SupportTicketController;
//use App\Http\Controllers\Api\oficer\OfficerController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\offbyadmAuthController;
use App\Http\Controllers\Api\officer\OfficerController;
use App\Http\Controllers\Api\officer\OfficerDashboardController;
use App\Http\Controllers\Api\Officer\OfficerJobController;
use App\Http\Controllers\Api\Officer\OfficerReleaseRequestController;
use App\Http\Controllers\Api\Officer\OfficerShipmentController;
use App\Http\Controllers\Api\Officer\OfficerTaskController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TasksController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
























/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});




///////////////////////////////////////////////////////////////////

// Authentication Routes
Route::prefix('importer')->group(function () {

  Route::post('/register', [ImporterAuthController::class, 'register']);

});

Route::post('/login', [ImporterAuthController::class, 'login']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ImporterAuthController::class, 'logout']);
});


//  فقط الأدمن يتحكم في الموظفين


Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/officers', [OfficerController::class, 'index']);
    Route::get('/officers/{id}', [OfficerController::class, 'show']);
    Route::post('/officers', [OfficerController::class, 'store']);
    Route::put('/officers/{id}', [OfficerController::class, 'update']);
    Route::delete('/officers/{id}', [OfficerController::class, 'destroy']);
});

//  الأدمن والموظف يتحكموا في المستوردين
Route::middleware(['auth:sanctum', 'admin-officer'])->prefix('admoffic')->group(function () {
    Route::get('/importers', [ImporterController::class, 'index']);
    Route::get('/importers/{id}', [ImporterController::class, 'show']);
    Route::post('/importers', [ImporterController::class, 'store']);
    Route::put('/importers/{id}', [ImporterController::class, 'update']);
    Route::delete('/importers/{id}', [ImporterController::class, 'destroy']);
});

// Log
Route::middleware(['auth:sanctum','admin'])->prefix('audit')->group(function () {
    Route::get('/display', [AuditLogController::class, 'index']);
    Route::get('/search', [AuditLogController::class, 'search']);
    Route::get('/show/{id}', [AuditLogController::class, 'show']);
    Route::delete('/destroy/{id}', [AuditLogController::class, 'destroy']);
});

// Notifications
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'all']); // كل الإشعارات
    Route::get('/notifications/unread', [NotificationController::class, 'unread']); // الغير مقروءة فقط
    Route::get('/notifications/count', [NotificationController::class, 'count']); // عددهم
    Route::get('/notifications/{id}', [NotificationController::class, 'show']); // إشعار محدد
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']); // تعليم كمقروء
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']); // تعليم الكل كمقروء
});

//Shipments Routes
Route::middleware(['auth:sanctum','admin-importer'])->group(function () {
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::get('/shipments/{id}', [ShipmentController::class, 'show']);
    Route::post('/shipments', [ShipmentController::class, 'store']);
    Route::put('/shipments/{id}', [ShipmentController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy']);
});



Route::middleware('auth:sanctum')->group(function () {
    Route::get('/release-requests', [RealeaseRequestController::class, 'index']);
    Route::get('/release-requests/{id}', [RealeaseRequestController::class, 'show']);
    Route::post('/release-requests', [RealeaseRequestController::class, 'store']);
    Route::put('/release-requests/{id}', [RealeaseRequestController::class, 'update']);
    Route::delete('/release-requests/{id}', [RealeaseRequestController::class, 'destroy']);

    // زرار القبول والرفض (frontend buttons)
    Route::patch('/release-requests/{id}/approve', fn($id) => app(RealeaseRequestController::class)->changeStatus($id, 'accepted'));
    Route::patch('/release-requests/{id}/reject', fn($id) => app(RealeaseRequestController::class)->changeStatus($id, 'refused'));
});








// Officer Jobs

// Review Shipments
Route::patch('/officer/shipments/{id}/review', [OfficerShipmentController::class, 'reviewShipment'])->middleware(['auth:sanctum', 'officer']); // middleware('auth:sanctum');

//review release requests
Route::middleware(['auth:sanctum' , 'officer'])->group(function () {
    Route::patch('/officer/release_requests/{id}/review', [OfficerReleaseRequestController::class, 'reviewReleaseRequest']);
});

//Officer Tasks
// Route::prefix('officer')->middleware(['auth:sanctum', 'officer'])->group(function () {
//     Route::get('/tasks', [OfficerTaskController::class, 'index']);
//     Route::get('/tasks/{id}', [OfficerTaskController::class, 'show']);
// });





//Admin Jobs
Route::prefix('admin')->middleware(['auth:sanctum'])->group(function () {

// Review Shipments
    Route::patch('/shipments/{id}/review', [AdminShipmentReviewController::class, 'reviewShipment']);

//review release requests
    Route::patch('/release-requests/{id}/review', [AdminReleaseRequestReviewController::class, 'reviewReleaseRequest']);
});
// Admin Tasks
//     Route::get('/tasks', [AdminTaskController::class, 'index']); // كل المهام الخاصة بالإدارة
//     Route::get('/tasks/{id}', [AdminTaskController::class, 'show']); // عرض تفاصيل مهمة واحدة
// });







Route::middleware(['auth:sanctum'])->group(function () {

    // 🔹 عرض كل المهام الخاصة بالمستخدم الحالي (مدير / موظف)
  Route::get('/tasks/created', [TasksController::class, 'createdTasks']);

    Route::get('/mytasks', [TasksController::class, 'myTasks']);

    // 🔹 عرض كل المهام اللي المستخدم أنشأها (بعتها لغيره)


    // 🔹 عرض تفاصيل مهمة واحدة (سواء هو المرسل أو المستقبل)
    Route::get('/tasks/{id}', [TasksController::class, 'show']);
});




// Task Management
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::post('tasks',[TaskController::class, 'store']);
    Route::get('tasks', [TaskController::class, 'index']);
    Route::get('tasks/{id}', [TaskController::class, 'show']);
    Route::put('tasks/{id}',[TaskController::class, 'update']);
    Route::delete('tasks/{id}', [TaskController::class, 'destroy']);
});


// Profile

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);
});





// Importer Dashboard


Route::middleware(['auth:sanctum'])->prefix('importer')->group(function () {

    //  البحث عن الشحنات وطلبات الإفراج
    Route::get('/dashboard/shipments/search', [DashboardController::class, 'searchShipments']);
    Route::get('/dashboard/releases/search', [DashboardController::class, 'searchReleases']);

    //  فلترة الشحنات وطلبات الإفراج حسب الحالة
    Route::get('/dashboard/shipments/filter', [DashboardController::class, 'filterShipments']);
    Route::get('/dashboard/releases/filter', [DashboardController::class, 'filterReleases']);

    //  إحصائيات الشحنات وطلبات الإفراج حسب الحالة
    Route::get('/dashboard/shipments/stats', [DashboardController::class, 'shipmentStats']);
    Route::get('/dashboard/releases/stats', [DashboardController::class, 'releaseStats']);

    //  تصدير CSV للشحنات وطلبات الإفراج
    Route::get('/dashboard/shipments/export/csv', [DashboardController::class, 'exportShipmentsCsv']);
    Route::get('/dashboard/releases/export/csv', [DashboardController::class, 'exportReleasesCsv']);

    //  تصدير PDF inline للشحنات وطلبات الإفراج
    Route::get('/dashboard/shipments/export/pdf', [DashboardController::class, 'exportShipmentsPdfInline']);
    Route::get('/dashboard/releases/export/pdf', [DashboardController::class, 'exportReleasesPdfInline']);
});


// Importer Pickups Date

Route::prefix('importer')->middleware(['auth:sanctum'])->group(function () {
    Route::get('/appointments', [ImporterPickupController::class, 'index']);
    Route::get('/appointments/{id}', [ImporterPickupController::class, 'show']);
    Route::delete('/appointments/{id}', [ImporterPickupController::class, 'destroy']);
});

// Support Tickets

// Importer
Route::middleware('auth:sanctum')->prefix('importer/support')->group(function () {
    Route::post('/tickets', [SupportTicketController::class, 'store']);
    Route::get('/tickets', [SupportTicketController::class, 'index']);
    Route::get('/tickets/{id}', [SupportTicketController::class, 'show']);
    Route::put('/tickets/{id}', [SupportTicketController::class, 'update']);
    Route::delete('/tickets/{id}', [SupportTicketController::class, 'destroy']);
});

// Admin
Route::middleware(['auth:sanctum','admin'])->prefix('admin/support')->group(function () {
    Route::get('/tickets', [AdminSupportTicketController::class, 'index']);
    Route::patch('/tickets/{id}/status', [AdminSupportTicketController::class, 'updateStatus']);
    Route::get('/tickets/{id}', [AdminSupportTicketController::class, 'show']);
    Route::delete('/tickets/{id}', [AdminSupportTicketController::class, 'destroy']);
});



//Officer Dashboard

Route::middleware(['auth:sanctum','officer'])->prefix('officer')->group(function () {
    // Shipments
    Route::get('/shipments/search', [OfficerDashboardController::class, 'searchShipments']);
    Route::get('/shipments/filter', [OfficerDashboardController::class, 'filterShipments']);
    Route::get('/shipments/stats/status', [OfficerDashboardController::class, 'shipmentStats']);
    Route::get('/shipments/stats/tasks', [OfficerDashboardController::class, 'taskStats']);
    Route::get('/shipments/export/csv', [OfficerDashboardController::class, 'exportShipmentsCsv']);
    Route::get('/shipments/export/pdf', [OfficerDashboardController::class, 'exportShipmentsPdfInline']);

    // Release Requests
    Route::get('/releases/search', [OfficerDashboardController::class, 'searchReleases']);
    Route::get('/releases/filter', [OfficerDashboardController::class, 'filterReleases']);
    Route::get('/releases/stats', [OfficerDashboardController::class, 'releaseStats']);
    Route::get('/releases/export/csv', [OfficerDashboardController::class, 'exportReleasesCsv']);
    Route::get('/releases/export/pdf', [OfficerDashboardController::class, 'exportReleasesPdfInline']);

    // Tasks
    Route::get('/tasks/filter', [OfficerDashboardController::class, 'filterTasks']);
    Route::get('/tasks/stats', [OfficerDashboardController::class, 'tasksStats']);
    Route::get('/tasks/export/csv', [OfficerDashboardController::class, 'exportTasksCsv']);
    Route::get('/tasks/export/pdf', [OfficerDashboardController::class, 'exportTasksPdfInline']);
});





//Admin Dashboard
Route::middleware(['auth:sanctum','admin'])->prefix('admin')->group(function () {
    // Shipments
    Route::get('/shipments/search', [AdminDashboardController::class, 'searchShipments']);
    Route::get('/shipments/filter', [AdminDashboardController::class, 'filterShipments']);
    Route::get('/shipments/stats', [AdminDashboardController::class, 'shipmentStats']);
    Route::get('/shipments/export/csv', [AdminDashboardController::class, 'exportShipmentsCsv']);
    Route::get('/shipments/export/pdf', [AdminDashboardController::class, 'exportShipmentsPdfInline']);

    // Releases
    Route::get('/releases/search', [AdminDashboardController::class, 'searchReleases']);
    Route::get('/releases/filter', [AdminDashboardController::class, 'filterReleases']);
    Route::get('/releases/stats', [AdminDashboardController::class, 'releaseStats']);
    Route::get('/releases/export/csv', [AdminDashboardController::class, 'exportReleasesCsv']);
    Route::get('/releases/export/pdf', [AdminDashboardController::class, 'exportReleasesPdfInline']);

    // Tasks
    Route::get('/tasks/filter', [AdminDashboardController::class, 'filterTasks']);
    Route::get('/tasks/stats', [AdminDashboardController::class, 'tasksStats']);
    Route::get('/tasks/export/csv', [AdminDashboardController::class, 'exportTasksCsv']);
    Route::get('/tasks/export/pdf', [AdminDashboardController::class, 'exportTasksPdfInline']);
});



// pusher

Route::get('/officers', [ChatController::class, 'listOfficers'])->middleware(['auth:sanctum','admin-importer']);

Route::middleware('auth:sanctum')->group(function(){

    Route::post('/conversations', [ChatController::class,'createConversation']);
    Route::get('/conversations', [ChatController::class,'listConversations']);
    Route::get('/conversations/{id}', [ChatController::class,'getConversation']);
    Route::post('/conversations/{id}/messages', [ChatController::class,'sendMessage']);
    Route::post('/conversations/{id}/mark-read', [ChatController::class,'markRead']);

    // admin supervise
    Route::get('/admin/conversations', [ChatController::class,'adminListConversations'])->middleware('admin');
    Route::get('/admin/conversations/{id}', [ChatController::class,'getConversation'])->middleware('admin');
});

// importer
// 26|JYFS7DKYbdON99pIrl4xyWx16ghPY8wYvHTfgjYZc9221561

// officer
// 27|rE2cDdehRZYv0jKrZgBNneOCyCdaws2kPwS4Kdajc7d55c0b
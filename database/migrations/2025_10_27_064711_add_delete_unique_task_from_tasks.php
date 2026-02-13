<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('tasks', function (Blueprint $table) {
        // 1️⃣ حذف الـ Foreign Key/Index لو مرتبطين بالاسم ده
        $table->dropForeign(['assigned_to']);
        $table->dropForeign(['assigned_by']);

        // 2️⃣ إزالة الـ Unique Constraint
        $table->dropUnique('unique_task_assignment');
    });
}

public function down()
{
    Schema::table('tasks', function (Blueprint $table) {
        // ترجيع اللي اتشال في حال rollback
        $table->unique(['assigned_to', 'taskable_type', 'taskable_id'], 'unique_task_assignment');

        $table->foreign('assigned_to')->references('id')->on('users')->onDelete('cascade');
        $table->foreign('assigned_by')->references('id')->on('users')->onDelete('cascade');
    });
}

};

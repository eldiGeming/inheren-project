<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identitas Audit splits auditee and auditor into their own cards, each with a position (jabatan), date and time.
     */
    public function up(): void
    {
        Schema::table('audit_departments', function (Blueprint $table) {
            $table->string('auditee_position')->nullable()->after('auditee');
            $table->date('auditee_date')->nullable()->after('auditee_position');
            $table->time('auditee_time')->nullable()->after('auditee_date');
            $table->string('auditor_position')->nullable()->after('auditor');
            $table->date('auditor_date')->nullable()->after('auditor_position');
            $table->time('auditor_time')->nullable()->after('auditor_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_departments', function (Blueprint $table) {
            $table->dropColumn(['auditee_position', 'auditee_date', 'auditee_time', 'auditor_position', 'auditor_date', 'auditor_time']);
        });
    }
};

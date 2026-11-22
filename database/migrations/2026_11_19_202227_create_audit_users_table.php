<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accounts of the internal audit module (admins and auditors), separate from the certification
     * app's `users` table so neither login opens the other's pages.
     *
     * `issued_password` is the password an admin issued to an auditor, encrypted with APP_KEY (not hashed)
     * so the admin can copy the login details again later. The login itself checks the hashed `password`.
     */
    public function up(): void
    {
        Schema::create('audit_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->text('issued_password')->nullable();
            $table->string('role', 20)->default('auditor')->index();
            $table->string('team')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_users');
    }
};

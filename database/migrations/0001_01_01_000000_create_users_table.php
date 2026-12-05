<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Versi ringkas: hanya tabel users.
 | Tabel bawaan Laravel yang tidak dipakai (sessions, cache, jobs, failed_jobs,
 | password_reset_tokens) sengaja tidak dibuat. Session & cache memakai file,
 | queue memakai sync (lihat .env).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

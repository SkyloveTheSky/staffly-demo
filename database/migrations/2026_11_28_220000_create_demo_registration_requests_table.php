<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->index();
            $table->string('pending_email')->nullable()->unique();
            $table->string('phone', 20);
            $table->string('password_hash')->nullable();
            $table->string('approval_token_hash')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_registration_requests');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('account_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_hash', 64);
            $table->string('name', 120);
            $table->timestamp('last_active_at');
            $table->unique(['user_id', 'device_hash']);
        });
        foreach (['personal_access_tokens', 'refresh_tokens'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('account_device_id')->nullable()->constrained('account_devices')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['personal_access_tokens', 'refresh_tokens'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('account_device_id'));
        }
        Schema::dropIfExists('account_devices');
    }
};

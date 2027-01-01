<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_client_links', function (Blueprint $table) {
            $table->unsignedBigInteger('no_reply_through_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('provider_client_links', function (Blueprint $table) {
            $table->dropColumn('no_reply_through_id');
        });
    }
};

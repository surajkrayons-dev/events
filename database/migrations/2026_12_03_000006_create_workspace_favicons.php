<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_favicons', function (Blueprint $table) {
            $table->string('workspace', 40)->primary();
            $table->string('mime_type', 32);
            $table->mediumText('image_base64');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_favicons');
    }
};

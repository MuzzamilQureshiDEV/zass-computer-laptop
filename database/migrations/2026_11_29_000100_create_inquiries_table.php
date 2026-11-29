<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('topic');
            $table->string('name');
            $table->string('phone', 32);
            $table->string('laptop')->nullable();
            $table->text('message');
            $table->boolean('is_handled')->default(false);
            $table->string('notified_via')->nullable(); // whatsapp_cloud / callmebot / null = not sent
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};

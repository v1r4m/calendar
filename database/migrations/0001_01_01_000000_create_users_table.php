<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 공유 캘린더. 초대 코드(또는 /join/{code} 링크)를 아는 사람만 참가할 수 있다.
        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->string('invite_code', 16)->unique();
            $table->timestamps();
        });

        // 한 사람은 캘린더 하나에만 속한다 (calendar_id null = 아직 없음)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->string('email')->unique();
            $table->string('password');
            $table->foreignId('calendar_id')->nullable()->constrained()->nullOnDelete();
            // 캘린더 안에서 내 일정 색
            $table->string('color', 7)->default('#e8618c');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('calendars');
    }
};

<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

// 메일 발송이 없어서 비밀번호를 잊으면 서버에서 직접 바꿔 준다
Artisan::command('user:password {email}', function (string $email) {
    $user = User::firstWhere('email', strtolower($email));
    if (! $user) {
        $this->error("{$email} 사용자가 없어요.");

        return 1;
    }

    $password = $this->secret('새 비밀번호 (8자 이상)');
    if (strlen((string) $password) < 8 || $password !== $this->secret('한 번 더')) {
        $this->error('비밀번호가 8자 미만이거나 서로 달라요.');

        return 1;
    }

    $user->password = $password;
    $user->setRememberToken(Str::random(60)); // 기존 자동로그인 해제
    $user->save();
    $this->info("{$user->name}({$user->email}) 비밀번호를 바꿨어요.");
})->purpose('사용자 비밀번호 재설정 (기존 자동로그인 해제)');

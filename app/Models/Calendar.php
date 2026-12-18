<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Calendar extends Model
{
    // 헷갈리는 글자(0/O, 1/I/L) 제외. 32^8 ≈ 1조 가지
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 8;

    protected static function booted(): void
    {
        static::creating(function (Calendar $calendar) {
            $calendar->invite_code ??= self::newCode();
        });
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class)->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** 사용자가 입력한 코드("abcd-efgh", 공백 등)를 저장 형식으로 */
    public static function normalizeCode(string $code): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($code));
    }

    public static function findByCode(string $code): ?self
    {
        $code = self::normalizeCode($code);

        return $code === '' ? null : self::firstWhere('invite_code', $code);
    }

    /** 이전 코드·링크는 더 이상 안 먹힌다 */
    public function regenerateCode(): void
    {
        $this->invite_code = self::newCode();
        $this->save();
    }

    /** 보여줄 때: ABCD-EFGH */
    public function displayCode(): string
    {
        return implode('-', str_split($this->invite_code, 4));
    }

    public function addMember(User $user): void
    {
        $used = $this->members()->pluck('color')->all();
        $palette = config('calendar.palette');
        $user->calendar_id = $this->id;
        $user->color = collect($palette)->first(fn ($c) => ! in_array($c, $used, true)) ?? $palette[0];
        $user->save();
    }

    /** 마지막 사람이 나가면 캘린더와 일정도 지운다 */
    public function removeMember(User $user): void
    {
        $user->calendar_id = null;
        $user->save();

        if (! $this->members()->exists()) {
            $this->events()->delete();
            $this->delete();
        }
    }

    private static function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (self::where('invite_code', $code)->exists());

        return $code;
    }
}

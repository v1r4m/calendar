<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'memo', 'start_date', 'end_date', 'owner_id'])]
class Event extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'owner_id' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** 기간 [$from, $to] 와 하루라도 겹치는 일정 */
    public function scopeOverlapping(Builder $query, string $from, string $to): void
    {
        $query->where('start_date', '<=', $to)->where('end_date', '>=', $from);
    }

    /** 담당자 없음 = 함께 (색 대신 멤버 색 점을 같이 찍는다) */
    public function isTogether(): bool
    {
        return $this->owner_id === null;
    }

    public function color(): ?string
    {
        return $this->owner?->color;
    }

    public function ownerLabel(): string
    {
        return $this->owner?->name ?? '함께';
    }

    /** 모달 폼을 채우는 데 쓰는 값 */
    public function toFormData(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'memo' => $this->memo,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'owner_id' => $this->owner_id,
        ];
    }
}

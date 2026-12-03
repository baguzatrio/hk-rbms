<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Support\LogOptions;

class Book extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Book')
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function beforeActivityLogged(Activity $activity, string $eventName)
    {
        if ($eventName === 'created') {
            $activity->description = "Membuat pengajuan booking: {$this->title}";
        }

        if ($eventName === 'updated') {
            if ($this->isDirty('status')) {
                $status = $this->status;
                if ($status === 'approved') {
                    $activity->description = "Menyetujui booking: {$this->title}";
                    $activity->event = 'approved';
                } elseif ($status === 'rejected') {
                    $activity->description = "Menolak booking: {$this->title}";
                    $activity->event = 'rejected';
                } elseif ($status === 'cancelled') {
                    if ($this->getOriginal('status') === 'approved') {
                        $activity->description = "Membatalkan booking yang telah disetujui: {$this->title}";
                    } else {
                        $activity->description = "Membatalkan booking: {$this->title}";
                    }
                    $activity->event = 'cancelled';
                }
            }

            if ($this->isDirty('checked_in_at')) {
                $activity->description = "Check-in ruangan: {$this->title}";
                $activity->event = 'checked_in';
            }

            if ($this->isDirty('checked_out_at')) {
                $activity->description = "Check-out ruangan: {$this->title}";
                $activity->event = 'checked_out';
            }
        }
    }

    protected $fillable = [
        'room_id', 'requester_id', 'title',
        'start_date', 'end_date', 'start_hour', 'finish_hour',
        'status', 'notes', 'remarks',
        'approved_by', 'approved_at', 'cancelled_at',
        'checked_in_at', 'checked_out_at',
        'pic_name', 'participants',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'approved_at'  => 'datetime',
        'cancelled_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    // ── Relasi ──────────────────────────────────────────

    public function room(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function requester(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ── Scopes ──────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeForRoom($query, int $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    // ── Helpers ─────────────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    public function isCheckedOut(): bool
    {
        return $this->checked_out_at !== null;
    }

    /**
     * Check-in dibuka 15 menit sebelum jam mulai hingga jam selesai rapat.
     */
    public function canCheckIn(?Carbon $now = null): bool
    {
        if (! $this->isApproved() || $this->isCheckedIn() || $this->isCheckedOut()) {
            return false;
        }

        $now = $now ?? now();
        $start = Carbon::parse($this->start_date->format('Y-m-d').' '.$this->start_hour);
        $endDate = $this->end_date ?? $this->start_date;
        $finish = Carbon::parse($endDate->format('Y-m-d').' '.$this->finish_hour);

        return $now->greaterThanOrEqualTo($start->copy()->subMinutes(15))
            && $now->lessThanOrEqualTo($finish);
    }

    public function canCheckOut(): bool
    {
        return $this->isCheckedIn() && ! $this->isCheckedOut();
    }

    /**
     * Cek apakah booking ini overlap dengan range tanggal & jam tertentu.
     * Digunakan untuk conflict detection saat membuat booking baru.
     */
    public static function hasConflict(
        int $roomId,
        string $startDate,
        string $endDate,
        string $startHour,
        string $finishHour,
        ?int $excludeId = null
    ): bool {
        return static::where('room_id', $roomId)
            ->where('status', 'approved')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where(function ($q2) use ($startDate, $endDate) {
                    $q2->whereDate('start_date', '>=', $startDate)
                       ->whereDate('start_date', '<=', $endDate);
                })
                ->orWhere(function ($q2) use ($startDate, $endDate) {
                    $q2->whereDate('end_date', '>=', $startDate)
                       ->whereDate('end_date', '<=', $endDate);
                })
                ->orWhere(function ($q2) use ($startDate, $endDate) {
                    $q2->whereDate('start_date', '<=', $startDate)
                       ->whereDate('end_date', '>=', $endDate);
                });
            })
            ->where(function ($q) use ($startHour, $finishHour) {
                $q->where('start_hour', '<', $finishHour)
                  ->where('finish_hour', '>', $startHour);
            })
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->exists();
    }
}

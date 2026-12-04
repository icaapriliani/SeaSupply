<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'store_id',
        'buyer_user_id',
        'status',
        'subtotal',
        'recipient_name',
        'recipient_phone',
        'delivery_address',
        'buyer_note',
        'payment_proof',
        'transaction_type',
    ];

    /**
     * Apakah pesanan sudah memenuhi syarat pembayaran (tunai luring atau bukti transfer terunggah).
     */
    public function hasCompletedPayment(): bool
    {
        return ($this->transaction_type === 'offline_cash') || !empty($this->payment_proof);
    }

    /**
     * Validasi transisi status agar pesanan belum dibayar tidak bisa diproses atau dikirim.
     */
    public function validateStatusTransition(string $newStatus): ?string
    {
        if (in_array($newStatus, ['processing', 'shipped', 'completed'], true) && !$this->hasCompletedPayment()) {
            return "Pesanan #{$this->order_code} belum dapat diproses atau dikirim karena pembayaran belum selesai (bukti pembayaran belum diunggah).";
        }

        if ($this->transaction_type !== 'offline_cash' && $this->status === 'pending' && in_array($newStatus, ['shipped', 'completed'], true)) {
            return "Pesanan #{$this->order_code} harus diverifikasi ke status Diproses terlebih dahulu sebelum dikirim atau diselesaikan.";
        }

        return null;
    }

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolPaymentEntry extends Model
{
    protected $fillable = ['school_id', 'amount', 'paid_on', 'payment_method', 'reference', 'note', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'paid_on' => 'date'];

    public function school()
    {
        return $this->belongsTo(Admin::class, 'school_id');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function getPaidOnAttribute($value)
    {
        return $value ? \Illuminate\Support\Carbon::parse($value) : null;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolPaymentAccount extends Model
{
    protected $fillable = ['school_id', 'agreed_amount', 'line_items', 'agreed_on', 'agreement_note', 'created_by'];

    protected $casts = ['agreed_amount' => 'decimal:2', 'line_items' => 'array', 'agreed_on' => 'date'];

    public function school()
    {
        return $this->belongsTo(Admin::class, 'school_id');
    }

    public function entries()
    {
        return $this->hasMany(SchoolPaymentEntry::class, 'school_id', 'school_id')->orderByDesc('paid_on')->orderByDesc('id');
    }

    public function entriesForTotals()
    {
        return $this->hasMany(SchoolPaymentEntry::class, 'school_id', 'school_id');
    }
}

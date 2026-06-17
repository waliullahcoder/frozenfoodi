<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RemunerationPayment extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['coa_setup_id', 'serial_no', 'year', 'month', 'date', 'order_qty', 'order_amout', 'qty_commission', 'amount_commission', 'total_commission', 'created_by', 'updated_by', 'deleted_by'];

    public function orders()
    {
        return $this->hasMany(RemunerationPaymentOrder::class, 'remuneration_payment_id');
    }

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class, 'voucher_no', 'serial_no')->where('voucher_type', 'Remuneration Payment');
    }
}

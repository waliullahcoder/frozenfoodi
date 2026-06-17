<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RemunerationPaymentOrder extends Model
{
    use HasFactory;
    protected $fillable = ['remuneration_payment_id', 'order_id'];
}

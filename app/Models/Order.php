<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

// Model pesanan: menyimpan identitas pembeli dan status transaksi.
class Order extends Model {
 protected $fillable=['number','customer_name','whatsapp','delivery_address','delivery_at','total','payment_method','payment_status','status','user_id'];
 protected $casts=['total'=>'integer','delivery_at'=>'datetime'];
 public function getDeliveryTimeRangeAttribute(): ?string {
  if(!$this->delivery_at)return null;
  return $this->delivery_at->format('H:i').' - '.$this->delivery_at->copy()->addHours(2)->format('H:i');
 }
 public function items(){return $this->hasMany(OrderItem::class);}
}

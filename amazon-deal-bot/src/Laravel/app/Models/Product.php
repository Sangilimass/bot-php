<?php
// File: src/Laravel/app/Models/Product.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'asin', 'title', 'image_url', 'price_original', 'price_discount',
        'currency', 'affiliate_link', 'fingerprint', 'apify_item_id',
        'sent_at', 'telegram_message_id', 'status'
    ];

    protected $casts = [
        'price_original' => 'decimal:2',
        'price_discount' => 'decimal:2',
        'sent_at' => 'datetime',
    ];

    public static function generateFingerprint(array $data): string
    {
        return hash('sha256', $data['asin'] . '|' . $data['price_discount'] . '|' . $data['currency']);
    }

    public function hasPriceChanged(array $newData): bool
    {
        return $this->price_discount != $newData['price_discount'];
    }
}
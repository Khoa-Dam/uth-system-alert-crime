<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','title','description','type','lat','lng','address','area_code','province','district','ward','street','source','attachments','status','severity','reported_at','geom'
    ];

    protected $casts = [
        'attachments' => 'array',
        'lat' => 'float',
        'lng' => 'float',
        'reported_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

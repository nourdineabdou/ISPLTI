<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Club extends Model
{
    protected $table = 'clubs';

    public $timestamps = false;

    protected $fillable = [
        'libellet',
		'libelletAr'
    ];

    public function etudiants()
    {
        return $this->belongsToMany(
            Etudiant::class,
            'etudiantclubs',
            'club_id',
            'etudiant_id'
        )->withPivot('date_inscription');
    }
}




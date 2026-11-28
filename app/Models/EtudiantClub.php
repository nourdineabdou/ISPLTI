<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class EtudiantClub extends Model
{
    protected $table = 'etudiantclubs';

    public $timestamps = false;

    protected $fillable = [
        'etudiant_id',
        'club_id',
        'date_inscription'
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'etudiant_id');
    }

    public function club()
    {
        return $this->belongsTo(Club::class, 'club_id');
    }
}




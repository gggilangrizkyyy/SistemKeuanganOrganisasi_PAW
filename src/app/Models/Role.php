<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const BENDAHARA = 'bendahara';

    public const KETUA_PENGAWAS = 'ketua_pengawas';

    /**
     * Tabel role tidak memakai kolom timestamp (PRD 10.1).
     */
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'display_name',
    ];

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Label yang aman ditampilkan di UI.
     */
    public function getLabelAttribute(): string
    {
        return $this->display_name;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuredCustomFieldsModel extends Model
{
    protected $connection = 'mysql2';


    protected $table = 'u_yf_insuredscf';


    protected $primaryKey = 'insuredid';


    public $timestamps = false;


    protected static function booted()
    {
        static::saving(function ($model) {
            throw new \RuntimeException('This model is read-only.');
        });

        static::deleting(function ($model) {
            throw new \RuntimeException('This model is read-only.');
        });
    }

    /**
     * Relationship back to main insured table
     */
    public function insured()
    {
        return $this->belongsTo(InsuredsModel::class, 'insuredid');
    }
}

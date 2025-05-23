<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class InsuredsModel extends Model
{

    protected $connection = 'mysql2';


    protected $table = 'u_yf_insureds';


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
     * Relationship to custom fields table
     */
    public function customFields()
    {
        return $this->hasOne(InsuredCustomFieldsModel::class, 'insuredid');
    }

    /**
     * Get all attributes including custom fields
     * Usage: $insured->all_attributes
     */
    public function getAllAttributesAttribute()
    {
        $attributes = $this->attributesToArray();
        $customFields = $this->customFields ? $this->customFields->attributesToArray() : [];

        return array_merge($attributes, $customFields);
    }

    public static function GetInsuredIdsByEmail($email) : ?array
    {
        $params = [
            $email
        ];
        return DB::connection('mysql2')->select("CALL pmc_get_insureds_ids_by_email(?)", $params);
    }

    public static function GetDataCasesByIds($id) : ?array
    {
        // Ensure the ID is an integer
        if (!is_numeric($id)) {
            \Log::error("Non-numeric ID passed to GetDataCasesByIds: " . print_r($id, true));
            return null;
        }

        $id = (int)$id;

        try {
            $result = DB::connection('mysql2')->select(
                "CALL pmc_get_cases_by_insuredid(?)",
                [$id]
            );

            return $result ?: null;
        } catch (\Exception $e) {
            \Log::error("Error getting cases by ID {$id}: " . $e->getMessage());
            return null;
        }
    }










}

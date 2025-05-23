<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CasesModel extends Model
{

    public static function GetDataDetailsbyCaseId($case_id): ?array
    {
        try {
            $result = DB::connection('mysql2')->select(
                "CALL pmc_getdetails_cases_by_caseid(?)",
                [$case_id]
            );

            return $result ? json_decode(json_encode($result), true) : null;
        } catch (\Exception $e) {
            \Log::error("Error getting cases by ID {$case_id}: " . $e->getMessage());
            return null;
        }
    }
}

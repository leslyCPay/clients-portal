<?php

namespace App\Helpers;

class StageHelper
{
    public static function processStage(string $value)
    {
        $new_stage='';

        $stages = [
            'Pre-Litigation' => 'Pre-Litigation',
            'Complaint' => 'Complaint',
            'Defendant MTD'=>'Complaint',
            'Plaintiff Discovery'=>'Plaintiff Discovery',
            'Defendant Discovery'=>'Plaintiff Discovery',
            'Plaintiff Deposition'=> 'Plaintiff Deposition',
            'Defendant Deposition'=>'Plaintiff Deposition',
            'Defendant MSJ'=>'Plaintiff MSJ',
            'Plaintiff MSJ'=> 'Plaintiff MSJ',
            'Appraisal'=>'Appraisal',
            'Mediation Arbitration'=>'Appraisal',
            'Trial'=>'Trial',
            'Appeal'=>'Trial',
            'Settlement'=>'Settlement',
            'PFS CRN 57.105'=>'Trial',
            'Witnesses'=>'Trial',
            'Settlement Negotiations'=>'Settlement'
        ];

        if (array_key_exists($value, $stages)) {
            $new_stage= $stages[$value];
        }

        return $new_stage;
    }


}

<?php

namespace App\Helpers;

use Illuminate\Database\Eloquent\Builder;

class QueryHelper
{
    /**
     * Replikasi dari getWhereBySatker
     */
    public static function applyWhereBySatker($query, $satker, $fieldSatker = 'IdSatker')
    {
        if ($satker) {
            $query->where($fieldSatker, $satker->IdSatker);
        }
    }

    /**
     * Replikasi dari getWhereByTingkatPeradilan
     */
    public static function applyWhereByTingkatPeradilan($query, $satker, $fieldSatker = 'IdSatker', $tableSatker = '')
    {
        if (!$satker) {
            return;
        }

        $idSatker = $satker->IdSatker;
        $prefix = $tableSatker ? $tableSatker . '.' : '';

        // Menggunakan grouping closure function untuk memastikan query WHERE terisolasi seperti tanda kurung ( ... OR ... )
        $query->where(function ($q) use ($satker, $idSatker, $fieldSatker, $prefix) {
            switch ($satker->LevelSatker) {
                case '1': // eselon 1
                    if ($idSatker == config('sikep.idSatkerBadilag')) {
                        $q->where($fieldSatker, $idSatker)
                            ->orWhere($prefix . 'IdBandingLingkunganPeradilan', config('sikep.idLingkunganAgama'));
                    } elseif ($idSatker == config('sikep.idSatkerBadilum')) {
                        $q->where($fieldSatker, $idSatker)
                            ->orWhere($prefix . 'IdBandingLingkunganPeradilan', config('sikep.idLingkunganUmum'));
                    } elseif ($idSatker == config('sikep.idSatkerBadimiltun')) {
                        $q->where($fieldSatker, $idSatker)
                            ->orWhereIn($prefix . 'IdBandingLingkunganPeradilan', config('sikep.idLingkunganMiltunArr'));
                    }
                    break;

                case '2': // tingkat banding
                    if ($idSatker == config('sikep.idSatkerMiltama')) {
                        $q->where($fieldSatker, $idSatker)
                            ->orWhere($prefix . 'IdBandingLingkunganPeradilan', config('sikep.idLingkunganMiliter'));
                    } else {
                        $q->where($fieldSatker, $idSatker)
                            ->orWhere($prefix . 'IdBanding', $satker->IdBanding);
                    }
                    break;

                default: // tingkat pertama
                    $q->where($fieldSatker, $idSatker);
                    break;
            }
        });
    }
}

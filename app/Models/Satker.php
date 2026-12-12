<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\FilterableSatkerAccess;

class Satker extends Model
{
    use FilterableSatkerAccess;
    
    protected $connection = 'mysql_eksternal';
    protected $table = 'tmst_satker';
    protected $primaryKey = 'IdSatker';
    public $incrementing = false;
    public $timestamps = false;
}

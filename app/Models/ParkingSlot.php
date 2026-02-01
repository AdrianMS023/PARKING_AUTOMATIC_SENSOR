<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParkingSlot extends Model
{
    protected $table = 'parking_slots';
    protected $fillable = ['slot_number', 'status', 'entry_time', 'exit_time'];
}

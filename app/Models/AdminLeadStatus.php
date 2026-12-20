<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// What an admin did with a lead on the Leads page (admin-only data, one row per business)
class AdminLeadStatus extends Model
{
    protected $primaryKey = 'admin_lead_status_id';

    protected $fillable = ['business_id', 'status', 'note', 'updated_by'];

    public const STATUSES = ['contacted' => 'Contacted', 'not_interested' => 'Not interested'];
}

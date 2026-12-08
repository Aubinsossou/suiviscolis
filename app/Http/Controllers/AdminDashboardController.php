<?php

namespace App\Http\Controllers;

use App\Models\DeliveryReport;
use App\Models\DeliveryRequest;
use App\Models\NotificationLog;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return view('admin.index', ['shipments' => Shipment::with('notificationLogs', 'deliveryProofNotifications')->withExists('deliveryProof')->when(request('q'), fn ($query, $q) => $query->where('tracking_number', 'like', '%'.str_replace(['%', '_'], '', $q).'%'))->when(request('status'), fn ($query, $status) => $query->where('status', $status))->latest()->get(), 'reports' => DeliveryReport::whereHas('shipment')->with('shipment')->latest()->get(), 'deliveryRequests' => DeliveryRequest::whereHas('shipment')->with('shipment')->latest()->get(), 'drivers' => User::where('role', 'driver')->where('is_admin', false)->where('is_active', true)->orderBy('name')->get(), 'staff' => User::whereIn('role', ['driver', 'employee'])->where('is_admin', false)->orderBy('name')->get()]);
    }

    public function diagnostic()
    {
        try {
            DB::select('select 1');
            $databaseOk = true;
        } catch (\Throwable $e) {
            $databaseOk = false;
        }
        $smtpLocal = config('mail.default') === 'smtp' && in_array(config('mail.mailers.smtp.host'), ['127.0.0.1', 'localhost'], true);

        return view('admin.diagnostic', ['databaseOk' => $databaseOk, 'smtpLocal' => $smtpLocal, 'mailer' => config('mail.default'), 'lastErrors' => $databaseOk ? NotificationLog::whereIn('status', ['unknown', 'unconfigured'])->latest()->limit(10)->get() : collect()]);
    }
}

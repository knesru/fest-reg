<?php

namespace App\Http\Controllers;

use App\Models\Auto;
use App\Services\ZhiguliMailService;
use Illuminate\Http\Request;

class ZhiguliMailWebhookController extends Controller
{
    public function webhook(Request $request, ZhiguliMailService $mail)
    {
        $expected = config('zhiguli_mail.api_token');
        if ($expected === '' || $request->header('X-Zhiguli-Mail-Token') !== $expected) {
            return response()->json(['ok' => false, 'error' => 'forbidden'], 403);
        }

        $scenario = (string) $request->input('scenario', '');
        $idAuto = (int) $request->input('id_auto', 0);

        $allowed = [
            ZhiguliMailService::SCENARIO_ADMIN_FEST_OK,
            ZhiguliMailService::SCENARIO_ADMIN_FEST_CANCEL,
            ZhiguliMailService::SCENARIO_ADMIN_FEST_ARRIVED,
            ZhiguliMailService::SCENARIO_ADMIN_RALLY_OK,
            ZhiguliMailService::SCENARIO_RALLY_PAYMENT,
        ];

        if ($idAuto < 1 || !in_array($scenario, $allowed, true)) {
            return response()->json(['ok' => false, 'error' => 'invalid_input'], 422);
        }

        $auto = Auto::find($idAuto);
        if (!$auto || trim((string) $auto->email_owner) === '') {
            return response()->json(['ok' => false, 'error' => 'auto_not_found'], 404);
        }

        $sent = $mail->runWebhookScenario($scenario, $auto);
        if (!$sent) {
            return response()->json(['ok' => false, 'error' => 'send_failed'], 500);
        }

        if ($scenario !== ZhiguliMailService::SCENARIO_RALLY_PAYMENT) {
            $auto->email_sent_status = $auto->status;
            $auto->save();
        }

        return response()->json(['ok' => true]);
    }
}

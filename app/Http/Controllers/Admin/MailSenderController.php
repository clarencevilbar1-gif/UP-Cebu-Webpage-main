<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InquiryMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MailSenderController extends Controller
{
    public function edit()
    {
        abort_unless(auth('admin')->user()->isAdminRole(), 403);
        return view('admin.mail-sender', ['email' => DB::table('mail_senders')->where('id', 1)->value('email')]);
    }

    public function update(Request $request)
    {
        abort_unless(auth('admin')->user()->isAdminRole(), 403);
        if (is_string($request->input('password'))) {
            $request->merge(['password' => str_replace(' ', '', $request->input('password'))]);
        }
        $data = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|size:16']);
        try {
            $transport = InquiryMailer::gmail($data['email'], $data['password'])->getSymfonyTransport();
            $transport->start();
            $transport->stop();
        } catch (TransportExceptionInterface $e) {
            return back()->withInput($request->only('email'))->withErrors(['password' =>
                'Could not connect to Gmail. Check the address, App Password and internet connection.']);
        }
        DB::table('mail_senders')->upsert([[
            'id' => 1, 'email' => $data['email'], 'password' => Crypt::encryptString($data['password']),
        ]], ['id'], ['email', 'password']);

        return back()->with('success_message', 'Gmail connected. Future inquiry emails will use this sender.');
    }
}
